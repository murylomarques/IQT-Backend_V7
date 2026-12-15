<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Portal FUP (/fup), tela Rota de hoje: agendas do dia × realizado, por território (polo), tipo de OS e tipo de técnico,
 * lidos do dw_operations_planning (conexão fup_ops, somente leitura).
 * · Agendas: hoje = OS com início agendado no dia (rota, última carga do Salesforce); dia passado = agendas do dia pela regra
 *   do BI "Operações - Qualidade de Agenda" (rpt_agenda_quality: sem ignoradas, sem improdutivas de Retorno ao COP e
 *   Sem Tabulação sem data posterior, território reportável, sem falha de processo).
 * · Concluídas = realizado do FUP: OS executadas (S) pela data de fechamento, da VIEW_CONSOLIDADO (core_ipo_consolidated_os),
 *   com os tipos do robô do FUP (Chip conta uma vez, dentro de Outros serviços).
 * · Pendentes = agendas − concluídas (o que não foi realizado; quebrado).
 * · Polo pelo nome do território do cadastro de cidades (como o BI). Técnico nunca sai pelo nome: só a contagem distinta.
 */
class FupRotaController extends Controller
{
    private const CACHE_S = 120;
    // tipos do FUP (o realizado só tem estes); o tipo de trabalho do Salesforce é convertido para eles
    private const TIPOS = ['Manutenção', 'Ativação', 'Retirada', 'Mudança de endereço', 'Outros serviços'];
    private const RKS_SQL = "CASE c.territory_name WHEN 'SUMARÉ' THEN 'CE01' WHEN 'SOROCABA' THEN 'CE02' WHEN 'CAMPINAS' THEN 'CE03' WHEN 'LENÇÓIS PAULISTA' THEN 'CO01' WHEN 'ARARAQUARA' THEN 'CO02' WHEN 'BARRETOS' THEN 'CO03' WHEN 'PRAIA GRANDE' THEN 'SE01' WHEN 'SÃO JOSÉ DOS CAMPOS' THEN 'SE02' WHEN 'JUNDIAÍ' THEN 'SE03' END";
    // tipo de trabalho do Salesforce → tipo do FUP
    private const TIPO_SF = "CASE %s WHEN 'Manutenção' THEN 'Manutenção' WHEN 'Ativação' THEN 'Ativação' WHEN 'Retirada de Equipamento' THEN 'Retirada' WHEN 'Mudança de endereço' THEN 'Mudança de endereço' ELSE 'Outros serviços' END";
    // tipo da VIEW_CONSOLIDADO → tipo do FUP (REPARO PREV entra em Manutenção; OUTROS SERVIÇOS já contém o Chip)
    private const TIPO_OS = "CASE o.os_type WHEN 'REPARO' THEN 'Manutenção' WHEN 'REPARO PREV' THEN 'Manutenção' WHEN 'ATIVAÇÃO' THEN 'Ativação' WHEN 'RETIRADA' THEN 'Retirada' WHEN 'MUD END' THEN 'Mudança de endereço' ELSE 'Outros serviços' END";

    /** GET /fup/rota?data=AAAA-MM-DD (padrão: hoje) */
    public function rota(Request $request)
    {
        if (!in_array('rota', $request->attributes->get('fup_user')['telas'], true)) {
            return response()->json(['erro' => 'Tela Rota de hoje não liberada para o seu usuário.'], 403);
        }
        $hoje = now('America/Sao_Paulo')->toDateString();
        $data = (string) $request->query('data', $hoje);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || $data > $hoje || $data < Carbon::parse($hoje)->subDays(7)->toDateString()) {
            return response()->json(['erro' => 'Data inválida (só os últimos 7 dias).'], 422);
        }

        return response()->json(Cache::remember("fup:rota:v2:$data", self::CACHE_S, fn () => $this->montar($data, $data === $hoje)));
    }

    private function montar(string $data, bool $hoje): array
    {
        $db = DB::connection('fup_ops');
        $rks = self::RKS_SQL;
        $chave = (int) str_replace('-', '', $data);

        // agendas do dia por polo × tipo de técnico × tipo
        if ($hoje) {
            $tipo = sprintf(self::TIPO_SF, 'w.work_type_name');
            $agendas = $db->select("
                SELECT $rks AS rks, CASE WHEN t.company_name = 'Desktop' THEN 'Próprio' ELSE 'Terceiro' END AS tt, $tipo AS tipo, COUNT(*) AS n
                  FROM rpt_service_appointment a
                  JOIN dim_work_type w ON w.work_type_key = a.work_type_key
                  LEFT JOIN dim_technician t ON t.technician_key = a.technician_key
                  LEFT JOIN dim_service_territory st ON st.service_territory_key = a.service_territory_key
                  LEFT JOIN dim_city c ON c.ibge_code = st.ibge_code
                 WHERE a.scheduled_date_key = ?
                 GROUP BY 1, 2, 3", [$chave]);
            $cargaAgenda = $db->selectOne("SELECT last_success_local AS em FROM rpt_pipeline_status WHERE pipeline_name = 'sf_service_appointment'")?->em;
        } else {
            $tipo = sprintf(self::TIPO_SF, 'q.work_type_name');
            $agendas = $db->select("
                SELECT $rks AS rks, CASE WHEN q.technician_type = 'Próprio' THEN 'Próprio' ELSE 'Terceiro' END AS tt, $tipo AS tipo, COUNT(*) AS n
                  FROM rpt_agenda_quality q
                  JOIN rpt_dim_city c ON c.city_key = q.city_key
                 WHERE q.scheduled_date_key = ?
                   AND c.is_reportable_territory = 1
                   AND q.process_failure_flag = 0
                   AND q.ignore_flag = 0
                   AND NOT (q.visit_result = 'Improdutiva' AND q.break_reason IN ('Retorno ao COP', 'COP - Retorno ao COP'))
                   AND NOT (q.visit_result = 'Improdutiva' AND q.later_date_flag = 'Não' AND q.break_reason = 'Sem Tabulação/Falha de Processo')
                 GROUP BY 1, 2, 3", [$chave]);
            $em = $db->selectOne('SELECT MAX(_loaded_at) AS em FROM fact_agenda_stamp WHERE scheduled_date_key = ?', [$chave])?->em;
            $cargaAgenda = $em ? Carbon::parse($em, 'UTC')->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i:s') : null;
        }

        // realizado (FUP): OS executadas pela data de fechamento, mesmos tipos e filtros do robô
        $tipoOs = self::TIPO_OS;
        $filtroOs = "FROM core_ipo_consolidated_os o
                  LEFT JOIN core_city_map m ON m.city_name_key = o.city_name
                  LEFT JOIN rpt_dim_city c ON c.ibge_code = m.ibge_code
                 WHERE o.executed_code = 'S' AND o.closed_ts_local >= ? AND o.closed_ts_local < ? + INTERVAL 1 DAY
                   AND o.os_type IN ('REPARO', 'REPARO PREV', 'ATIVAÇÃO', 'RETIRADA', 'MUD END', 'OUTROS SERVIÇOS')
                   AND (o.os_status IS NULL OR o.os_status <> 'On Hold')";
        $realizado = $db->select("
            SELECT $rks AS rks, CASE WHEN o.technician_employment_type = 'PROPRIO' THEN 'Próprio' ELSE 'Terceiro' END AS tt, $tipoOs AS tipo, COUNT(*) AS n
              $filtroOs
             GROUP BY 1, 2, 3", [$data, $data]);
        // técnicos que realizaram no dia (contagem distinta por polo e no total; o login não sai do banco)
        $tecPolo = $db->select("SELECT $rks AS rks, COUNT(DISTINCT o.technician_login) AS n $filtroOs GROUP BY 1", [$data, $data]);
        $tecTotal = $db->selectOne("SELECT COUNT(DISTINCT o.technician_login) AS n $filtroOs AND ($rks) IS NOT NULL", [$data, $data])?->n;
        $cargaReal = $db->selectOne("SELECT MAX(_loaded_at) AS em FROM core_ipo_consolidated_os")?->em;

        // linhas: polo, tipo de técnico, tipo de OS, agendas, concluídas (só os 9 polos; cidade sem território fica fora, como no BI)
        $l = [];
        foreach ([[$agendas, 3], [$realizado, 4]] as [$rows, $i]) {
            foreach ($rows as $r) {
                if (!$r->rks) {
                    continue;
                }
                $k = "$r->rks|$r->tt|$r->tipo";
                $l[$k] ??= [$r->rks, $r->tt, $r->tipo, 0, 0];
                $l[$k][$i] += (int) $r->n;
            }
        }
        $tec = [];
        foreach ($tecPolo as $r) {
            if ($r->rks) {
                $tec[$r->rks] = (int) $r->n;
            }
        }

        return [
            'data' => $data,
            'hoje' => $hoje,
            'regra' => 'fup',
            'agendaFonte' => $hoje ? 'rota do Salesforce (rpt_service_appointment)' : 'agendas do BI Qualidade de Agenda (rpt_agenda_quality)',
            'cargaAgenda' => $cargaAgenda ? substr((string) $cargaAgenda, 0, 19) : null,
            'cargaRealizado' => $cargaReal ? Carbon::parse($cargaReal, 'UTC')->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i:s') : null,
            'extraido' => now('America/Sao_Paulo')->format('Y-m-d H:i:s'),
            'tipos' => self::TIPOS,
            'colunas' => ['rks', 'tipoTecnico', 'tipoOs', 'agendas', 'concluidas'],
            'linhas' => array_values($l),
            'tecnicos' => $tec + ['_total' => (int) $tecTotal],
        ];
    }
}

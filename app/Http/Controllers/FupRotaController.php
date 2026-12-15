<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Portal FUP (/fup), tela Rota de hoje: OS com início agendado no dia, por território, tipo de OS e tipo de técnico
 * (mesmas regras da planilha Rota_Hoje_Pendentes), lidas do dw_operations_planning (conexão fup_ops, somente leitura).
 * · Pendente = status diferente de Concluída, Suspensa e Cancelado.
 * · Tipo de técnico = empresa do técnico: "Desktop" = Próprio; outra = Terceiro; sem técnico atribuído = Sem técnico.
 * · Território RKS = território de serviço do Salesforce → cidade (IBGE) → território do cadastro de cidades (dim_city).
 * · Técnico só por código anônimo (hash com a chave da aplicação); o nome não é lido.
 * · É a foto da última carga de agendamentos do Salesforce no DW (horário vai junto, a tela mostra).
 */
class FupRotaController extends Controller
{
    private const CACHE_S = 120;
    private const TIPOS = ['Manutenção', 'Ativação', 'Retirada de Equipamento', 'Mudança de endereço', 'Serviços Adicionais', 'Alteração de Plano'];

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

        return response()->json(Cache::remember("fup:rota:$data", self::CACHE_S, fn () => $this->montar($data)));
    }

    private function montar(string $data): array
    {
        $db = DB::connection('fup_ops');
        $tipos = implode(',', array_fill(0, count(self::TIPOS), '?'));
        $linhas = $db->select("
            SELECT COALESCE(c.regional_name, 'SEM CADASTRO') AS regional,
                   COALESCE(c.territory_short_code, 'SEM CADASTRO') AS rks,
                   COALESCE(st.territory_name, 'SEM TERRITÓRIO') AS territorio,
                   st.city_name AS cidade,
                   CASE WHEN t.technician_key IS NULL OR t.technician_key <= 0 THEN 'Sem técnico'
                        WHEN t.company_name = 'Desktop' THEN 'Próprio' ELSE 'Terceiro' END AS tipo_tecnico,
                   CASE WHEN t.technician_key IS NULL OR t.technician_key <= 0 THEN NULL
                        ELSE UPPER(LEFT(SHA2(CONCAT(?, t.technician_durable_key), 256), 8)) END AS tecnico,
                   CASE WHEN w.work_type_name IN ($tipos) THEN w.work_type_name ELSE 'Outros' END AS tipo_os,
                   CASE s.status_name WHEN 'Concluída' THEN 'concluida' WHEN 'Suspensa' THEN 'suspensa'
                        WHEN 'Cancelado' THEN 'cancelada' ELSE 'pendente' END AS situacao,
                   COUNT(*) AS os
              FROM rpt_service_appointment a
              JOIN dim_appointment_status s ON s.appointment_status_key = a.appointment_status_key
              JOIN dim_work_type w ON w.work_type_key = a.work_type_key
              LEFT JOIN dim_technician t ON t.technician_key = a.technician_key
              LEFT JOIN dim_service_territory st ON st.service_territory_key = a.service_territory_key
              LEFT JOIN dim_city c ON c.ibge_code = st.ibge_code
             WHERE a.scheduled_date_key = ?
             GROUP BY 1, 2, 3, 4, 5, 6, 7, 8", array_merge([config('app.key') . '|fup-rota|'], self::TIPOS, [(int) str_replace('-', '', $data)]));

        $foto = $db->selectOne("SELECT last_success_local FROM rpt_pipeline_status WHERE pipeline_name = 'sf_service_appointment'");
        $fato = $db->selectOne("SELECT last_success_local FROM rpt_pipeline_status WHERE pipeline_name = 'build_fact_service_appointment'");

        return [
            'data' => $data,
            'fonte' => 'dw_operations_planning',
            'foto' => $foto ? substr((string) $foto->last_success_local, 0, 19) : null,     // última carga dos agendamentos do Salesforce
            'montado' => $fato ? substr((string) $fato->last_success_local, 0, 19) : null,  // última montagem da fact_service_appointment
            'extraido' => now('America/Sao_Paulo')->format('Y-m-d H:i:s'),
            'tipos' => self::TIPOS,
            'colunas' => ['regional', 'rks', 'territorio', 'cidade', 'tipoTecnico', 'tecnico', 'tipoOs', 'situacao', 'os'],
            'linhas' => array_map(fn ($r) => [$r->regional, $r->rks, $r->territorio, $r->cidade, $r->tipo_tecnico, $r->tecnico, $r->tipo_os, $r->situacao, (int) $r->os], $linhas),
        ];
    }
}

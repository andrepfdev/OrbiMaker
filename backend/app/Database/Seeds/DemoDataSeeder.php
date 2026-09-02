<?php

namespace App\Database\Seeds;

use App\Database\Factories\AlternativaFactory;
use App\Database\Factories\AvaliacaoFactory;
use App\Database\Factories\BannerFactory;
use App\Database\Factories\EscolaFactory;
use App\Database\Factories\EventoFactory;
use App\Database\Factories\MaterialFactory;
use App\Database\Factories\MissaoFactory;
use App\Database\Factories\NoticiaFactory;
use App\Database\Factories\QuestaoFactory;
use App\Database\Factories\JornadaFactory;
use App\Database\Factories\UserFactory;
use CodeIgniter\Database\Seeder;

/**
 * Popula o ambiente de desenvolvimento com dados fake fabricados via
 * App\Database\Factories (equivalente às factories do Laravel).
 *
 * Nunca deve rodar em produção — só serve para ter uma base de dados
 * "de demonstração" para desenvolver e explorar a aplicação localmente.
 *
 * Uso: php spark db:seed DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('DemoDataSeeder não pode ser executado em produção.');
        }

        $adminId = $this->getAdminId();

        $escolaIds = $this->criarEscolas();
        $professorIds = $this->criarUsuarios($escolaIds);
        $this->criarBanners();
        $jornadaIds = $this->criarJornadasComConteudo($adminId);
        $this->criarEventos($adminId);
        $this->criarNoticias($adminId);

        echo "DemoDataSeeder: dados fake fabricados com sucesso.\n";
    }

    private function getAdminId(): int
    {
        $admin = $this->db->table('users')
            ->where('email', 'admin@ava.semed.ma.gov.br')
            ->get()->getRowArray();

        return $admin ? (int) $admin['id'] : 1;
    }

    private function criarEscolas(int $count = 6): array
    {
        $tipoId = (int) ($this->db->table('tipo_escolas')->select('id')->get()->getRowArray()['id'] ?? 1);

        $factory = new EscolaFactory();
        $ids     = [];

        foreach ($factory->createMany($count, ['tipo_id' => $tipoId]) as $escola) {
            $ids[] = (int) $escola['id'];
        }

        echo 'DemoDataSeeder: ' . count($ids) . " escolas fabricadas.\n";

        return $ids;
    }

    private function criarUsuarios(array $escolaIds, int $count = 12): array
    {
        $roleMap = [];
        foreach ($this->db->table('roles')->get()->getResultArray() as $role) {
            $roleMap[$role['name']] = (int) $role['id'];
        }

        $factory = new UserFactory();
        $ids     = [];

        foreach (range(1, $count) as $i) {
            $roleName = ['professor', 'professor', 'professor', 'formador', 'gestor'][$i % 5];
            $escolaId = $roleName === 'professor' ? $escolaIds[array_rand($escolaIds)] : null;

            $user = $factory->create([
                'school_id' => $escolaId,
            ]);
            $ids[] = (int) $user['id'];

            $this->db->table('roles_users')->insert([
                'user_id'     => $user['id'],
                'role_id'     => $roleMap[$roleName] ?? $roleMap['professor'],
                'assigned_by' => $this->getAdminId(),
                'status'      => 'active',
            ]);
        }

        echo 'DemoDataSeeder: ' . count($ids) . " usuários fabricados.\n";

        return $ids;
    }

    private function criarBanners(int $count = 3): void
    {
        (new BannerFactory())->createMany($count);
        echo "DemoDataSeeder: {$count} banners fabricados.\n";
    }

    private function criarJornadasComConteudo(int $adminId, int $count = 4): array
    {
        $areaIds = array_column($this->db->table('area_conhecimento')->select('id')->get()->getResultArray(), 'id');
        $etapaIds = array_column($this->db->table('etapa_ensino')->select('id')->get()->getResultArray(), 'id');

        $jornadaFactory   = new JornadaFactory();
        $missaoFactory   = new MissaoFactory();
        $materialFactory = new MaterialFactory();
        $avaliacaoFactory = new AvaliacaoFactory();
        $questaoFactory   = new QuestaoFactory();
        $alternativaFactory = new AlternativaFactory();

        $jornadaIds = [];

        foreach (range(1, $count) as $i) {
            $jornada = $jornadaFactory->create([
                'area_conhecimento_id' => $areaIds[array_rand($areaIds)],
                'etapa_ensino_id'      => $etapaIds[array_rand($etapaIds)],
                'criado_por'           => $adminId,
            ]);
            $jornadaIds[] = (int) $jornada['id'];

            foreach (range(1, 3) as $ordemMissao) {
                $missao = $missaoFactory->create([
                    'jornada_id'      => $jornada['id'],
                    'ordem_exibicao' => $ordemMissao,
                ]);

                foreach (range(1, 3) as $ordemMaterial) {
                    $materialFactory->create([
                        'missao_id'      => $missao['id'],
                        'ordem_exibicao' => $ordemMaterial,
                    ]);
                }

                $avaliacao = $avaliacaoFactory->create(['missao_id' => $missao['id']]);

                foreach (range(1, 3) as $ordemQuestao) {
                    $questao = $questaoFactory->create([
                        'avaliacao_id'   => $avaliacao['id'],
                        'ordem_exibicao' => $ordemQuestao,
                    ]);

                    $alternativaFactory->create(['questao_id' => $questao['id'], 'correta' => 1, 'ordem_exibicao' => 1]);
                    foreach (range(2, 4) as $ordemAlternativa) {
                        $alternativaFactory->create(['questao_id' => $questao['id'], 'correta' => 0, 'ordem_exibicao' => $ordemAlternativa]);
                    }
                }
            }
        }

        echo 'DemoDataSeeder: ' . count($jornadaIds) . " jornadas (com missões, materiais e avaliações) fabricadas.\n";

        return $jornadaIds;
    }

    private function criarEventos(int $adminId, int $count = 5): void
    {
        (new EventoFactory())->createMany($count, ['criado_por' => $adminId]);
        echo "DemoDataSeeder: {$count} eventos fabricados.\n";
    }

    private function criarNoticias(int $adminId, int $count = 8): void
    {
        (new NoticiaFactory())->createMany($count, ['criado_por' => $adminId]);
        echo "DemoDataSeeder: {$count} notícias fabricadas.\n";
    }
}

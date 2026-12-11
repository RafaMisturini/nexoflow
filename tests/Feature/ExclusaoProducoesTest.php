<?php

namespace Tests\Feature;

use App\Models\{Colaborador, DesempenhoHistorico, Pontuacao, Producao, ProducaoInjetora, Produto, Setor, User};
use App\Services\DesempenhoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExclusaoProducoesTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $perfil = 'gerente', bool $ativo = true): User
    {
        return User::create(['name' => 'Pessoa', 'email' => uniqid().'@example.com', 'password' => 'password', 'perfil' => $perfil, 'ativo' => $ativo]);
    }

    private function registro(bool $injetora = false): Producao|ProducaoInjetora
    {
        $autor = $this->usuario('embalador');
        if ($injetora) {
            $produto = Produto::create(['codigo' => uniqid(), 'tipo_produto' => 'cuba', 'ativo' => true]);

            return ProducaoInjetora::create(['produto_id' => $produto->id, 'usuario_id' => $autor->id, 'codigo_modelo' => $produto->codigo, 'descricao_modelo' => '', 'data_producao' => '2026-10-01', 'quantidade' => 25]);
        }
        $colaborador = Colaborador::create(['nome' => 'Pessoa', 'sigla' => uniqid(), 'setor_id' => Setor::firstOrCreate(['nome' => 'Acabamento'])->id, 'ativo' => true]);

        return Producao::create(['colaborador_id' => $colaborador->id, 'usuario_id' => $autor->id, 'tipo_produto' => 'cuba', 'data_producao' => '2026-10-01', 'quantidade' => 25, 'dias_equivalentes' => 1]);
    }

    private function dados($registro, bool $injetora): array
    {
        return ['versao' => app(DesempenhoService::class)->versao($registro->fresh(), $injetora ? 'injetora' : 'producao_correcao')];
    }

    public function test_gerente_exclui_definitivamente_lancamento_e_historico_sem_afetar_outros_registros(): void
    {
        foreach ([false, true] as $injetora) {
            $registro = $this->registro($injetora);
            $outro = $this->registro($injetora);
            $gerente = $this->usuario();
            $tipo = $injetora ? 'injetora' : 'producao_correcao';
            foreach ([$registro, $outro] as $item) {
                DesempenhoHistorico::create(['tipo' => $tipo, 'registro_id' => $item->id, 'usuario_id' => $gerente->id,
                    'justificativa' => 'Correção anterior.', 'antes' => null, 'depois' => $item->toArray()]);
            }
            $this->actingAs($gerente)->delete(route($injetora ? 'injetora.destroy' : 'producoes.destroy', $registro), $this->dados($registro, $injetora))
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseMissing($registro->getTable(), ['id' => $registro->id]);
            $this->assertDatabaseHas($registro->getTable(), ['id' => $outro->id, 'quantidade' => 25]);
            $this->assertDatabaseMissing('desempenho_historicos', ['tipo' => $tipo, 'registro_id' => $registro->id]);
            $this->assertDatabaseHas('desempenho_historicos', ['tipo' => $tipo, 'registro_id' => $outro->id]);
            $this->assertSame(25, $registro->newQuery()->sum('quantidade'));
        }
    }

    public function test_apenas_gerente_ativo_pode_excluir_inclusive_por_requisicao_direta(): void
    {
        foreach ([false, true] as $injetora) {
            $registro = $this->registro($injetora);
            $url = route($injetora ? 'injetora.destroy' : 'producoes.destroy', $registro);
            $this->delete($url)->assertRedirect(route('login'));
            foreach ([$this->usuario('lider'), $this->usuario('embalador'), $this->usuario('gerente', false)] as $user) {
                $this->actingAs($user)->delete($url, $this->dados($registro, $injetora))->assertForbidden();
            }
            $this->assertDatabaseHas($registro->getTable(), ['id' => $registro->id]);
            auth()->forgetGuards();
        }
    }

    public function test_exclusao_exige_versao_e_rejeita_registro_desatualizado(): void
    {
        foreach ([false, true] as $injetora) {
            $registro = $this->registro($injetora);
            $url = route($injetora ? 'injetora.destroy' : 'producoes.destroy', $registro);
            $this->actingAs($this->usuario())->delete($url, [])->assertSessionHasErrors('versao');
            $dados = $this->dados($registro, $injetora);
            $registro->update(['quantidade' => 30]);
            $this->delete($url, $dados)->assertSessionHasErrors('versao');
            $this->assertDatabaseHas($registro->getTable(), ['id' => $registro->id, 'quantidade' => 30]);
        }
    }

    public function test_premiacao_aprovada_bloqueia_exclusao_ate_reabertura(): void
    {
        foreach ([false, true] as $injetora) {
            $registro = $this->registro($injetora);
            $gerente = $this->usuario();
            $pessoa = $injetora ? $this->registro()->colaborador : $registro->colaborador;
            $premio = ['status' => 'aprovado', 'inicio' => '2026-10-01', 'fim' => '2026-10-31', 'regra' => $injetora ? '2026-10-meta-coletiva-injetora' : 'acabamento'];
            $avaliacao = Pontuacao::create(['colaborador_id' => $pessoa->id, 'usuario_id' => $gerente->id, 'mes' => 10, 'ano' => 2026, 'pontuacao' => 80, 'premio_dados' => $premio]);
            $url = route($injetora ? 'injetora.destroy' : 'producoes.destroy', $registro);
            $this->actingAs($gerente)->delete($url, $this->dados($registro, $injetora))->assertSessionHasErrors($injetora ? 'exclusao' : 'data_producao');
            $this->assertDatabaseHas($registro->getTable(), ['id' => $registro->id]);
            $avaliacao->update(['premio_dados' => [...$premio, 'status' => 'rascunho']]);
            $this->delete($url, $this->dados($registro, $injetora))->assertSessionHasNoErrors();
            $this->assertDatabaseMissing($registro->getTable(), ['id' => $registro->id]);
        }
    }

    public function test_botao_de_exclusao_visivel_apenas_para_gerente(): void
    {
        $registro = $this->registro();
        $this->actingAs($this->usuario())->get(route('producoes.index', ['data' => '2026-10-01']))->assertOk()->assertSee(route('producoes.destroy', $registro), false);
        $this->actingAs($registro->usuario)->get(route('producoes.index'))->assertOk()->assertDontSee('action="'.route('producoes.destroy', $registro).'"', false);
        $injetora = $this->registro(true);
        $this->actingAs($this->usuario())->get(route('injetora.index', ['data' => '2026-10-01']))->assertOk()->assertSee(route('injetora.destroy', $injetora), false);
    }
}

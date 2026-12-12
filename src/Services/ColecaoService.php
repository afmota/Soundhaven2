<?php
namespace App\Services;

use App\Repositories\ColecaoRepository;

class ColecaoService {

    private $repository;

    public function __construct() {
        $this->repository = new ColecaoRepository();
    }

    public function getGridColecao($pagina, $filtros = []) {

        $limit = 25;
        $offset = ($pagina - 1) * $limit;

        // Repassamos os filtros para a busca dos itens e para a contagem total
        $itens = $this->repository->buscarParaGrid($limit, $offset, $filtros);
        $totalRegistros = $this->repository->contarTotal($filtros);

        $totalPaginas = ceil($totalRegistros / $limit) ?: 1;

        $maxLinks = 2;

        $inicioPagina = max(1, $pagina - $maxLinks);
        $fimPagina = min($totalPaginas, $pagina + $maxLinks);

        // Retornamos também os filtros para que a View possa manter os estados nos inputs
        return [
            'albuns' => $itens,
            'paginaAtual' => $pagina,
            'totalPaginas' => $totalPaginas,
            'inicioPagina' => $inicioPagina,
            'fimPagina' => $fimPagina,
            'totalRegistros' => $totalRegistros,
            'filters' => $filtros,
            'artistas' => $this->buscarArtistasComAlbunsNaColecao(),
            'gravadoras' => $this->buscarTodasGravadoras(),
            'tipos' => $this->buscarTodosTipos(),
            'situacoes' => $this->repository->getAllSituacoes(),
            'formatos' => $this->buscarTodosFormatos()
        ];
    }

    public function getAlbumSugerido() {
        $nuncaExecutados = $this->repository->buscarParaGrid(1, 0, [
            'nunca_executado' => true,
            'ordem' => 'aleatorio'
        ]);
        if (!empty($nuncaExecutados)) {
            return $nuncaExecutados[0];
        }

        $maisAntigos = $this->repository->buscarParaGrid(10, 0, [
            'ordem' => 'menos_executado'
        ]);
        if (empty($maisAntigos)) {
            return null;
        }

        return $maisAntigos[random_int(0, count($maisAntigos) - 1)];
    }

    public function getFaixasPorMidia($midiaId) {
        return $this->repository->buscarFaixasPorMidia($midiaId);
    }

    public function salvarVideoDaFaixa($midiaId, $numeroFaixa, $videoUrl) {
        return $this->repository->atualizarVideoFaixa($midiaId, $numeroFaixa, $videoUrl);
    }

    public function desativarMidia($midiaId) {
        return $this->repository->marcarComoInativo($midiaId);
    }

    public function buscarDetalhesMidia($midiaId) {
        return $this->repository->buscarDetalhesMidia($midiaId);
    }

    public function buscarTodasGravadoras() {
        return $this->repository->buscarTodasGravadoras();
    }

    public function buscarTodosArtistas() {
        return $this->repository->getAllArtistas();
    }

    public function buscarArtistasComAlbunsNaColecao() {
        return $this->repository->buscarArtistasComAlbunsNaColecao();
    }
    
    public function buscarTodosTipos() {
        return $this->repository->getAllTipos();
    }

    public function buscarTodosFormatos() {
        return $this->repository->getAllFormatos();
    }

    public function listarTodasSugestoes() {
        return [
            'generos'    => $this->repository->getAllGeneros(),
            'estilos'    => $this->repository->getAllEstilos(),
            'produtores' => $this->repository->getAllProdutores()
        ];
    }

    /**
     * ATUALIZAR ÁLBUM - Agora com tratamento de gravadora dinâmica
     */
public function atualizarAlbum($midiaId, $dados) {
    try {
        $this->repository->iniciarTransacao();

        // --- CORREÇÃO DA CAPA ---
        if (!isset($dados['capa_url']) && isset($dados['edicaoCapaUrl'])) {
            $dados['capa_url'] = $dados['edicaoCapaUrl'];
        }
        $dados['capa_url'] = $dados['capa_url'] ?? '';

        // --- TRATAMENTO DA GRAVADORA DINÂMICA NA EDIÇÃO ---
        if (!empty($dados['gravadora_nome'])) {
            $idGravadora = $this->repository->buscarOuCriarGravadora($dados['gravadora_nome']);
            $dados['gravadora_id'] = $idGravadora;
        }

        // === MÁGICA DO FORMATO AQUI ===
        // Se o formato veio do select, atualiza ele direto na tabela de mídias
        if (!empty($dados['formato_id'])) {
            $db = \App\Config\Database::getConnection();
            $stmtFormato = $db->prepare("UPDATE tb_midias SET formato_id = :formato_id WHERE midia_id = :midia_id");
            $stmtFormato->execute([
                'formato_id' => $dados['formato_id'],
                'midia_id'   => $midiaId
            ]);
        }

        // 1. Dados Básicos (Atualiza a tabela tb_albuns)
        $this->repository->updateDadosBasicos($midiaId, $dados['album_id'], $dados);

        // 2. Tags N:N
        $this->repository->salvarGeneros($dados['album_id'], $dados['generos'] ?? []);
        $this->repository->salvarEstilos($dados['album_id'], $dados['estilos'] ?? []);
        $this->repository->salvarProdutores($dados['album_id'], $dados['produtores'] ?? []);

        // 3. Faixas
        $this->repository->salvarFaixas($midiaId, $dados['faixas'] ?? []);

        $this->repository->confirmarTransacao();
        return true;

    } catch (\Exception $e) {
        $this->repository->cancelarTransacao();
        error_log("Erro no atualizarAlbum: " . $e->getMessage());
        return false;
    }
}

    public function buscarPorId($id) {
        return $this->repository->buscarDetalhesAlbum($id);
    }

    public function inserirNovoAlbumNaColecao($dados) {
        try {
            $this->repository->iniciarTransacao();

            $albumId = (int)$dados['album_id'];

            // --- TRATAMENTO DA GRAVADORA DINÂMICA ---
            if (!empty($dados['gravadora_nome'])) {
                $idGravadora = $this->repository->buscarOuCriarGravadora($dados['gravadora_nome']);
                $dados['gravadora_id'] = $idGravadora;
            }

            // 1. Sincroniza Tags do Álbum
            $this->repository->salvarGeneros($albumId, $dados['generos'] ?? []);
            $this->repository->salvarEstilos($albumId, $dados['estilos'] ?? []);
            $this->repository->salvarProdutores($albumId, $dados['produtores'] ?? []);

            // 2. Insere a Mídia
            $midiaId = $this->repository->inserirNovaMidia($dados);

            // 3. Faixas e Status
            if (!empty($dados['faixas'])) {
                $this->repository->salvarFaixas($midiaId, $dados['faixas']);
            }
            $this->repository->atualizarStatusAlbum($albumId, 4);

            $this->repository->confirmarTransacao();
            return true;

        } catch (\Exception $e) {
            $this->repository->cancelarTransacao();
            error_log("Erro na aquisição: " . $e->getMessage());
            return false;
        }
    }

    public function marcarComoOuvido($midiaId) {
        return $this->repository->registrarExecucao($midiaId);
    }

    public function getValorTotalColecao() {
        return $this->repository->getValorTotalColecao();
    }

    public function getTempoTotalFormatado() {
        $segundosTotais = $this->repository->getTempoTotalColecao();

        $horas = floor($segundosTotais / 3600);
        $minutos = floor(($segundosTotais % 3600) / 60);
        $segundos = $segundosTotais % 60;

        // Retorna no formato: 125h 40m 15s
        return sprintf("%dh %02dm %02ds", $horas, $minutos, $segundos);
    }

    public function getTotalFaixas() {
        return $this->repository->getTotalFaixasColecao();
    }

    public function getTempoMedioFormatado() {
        $segundosMedios = $this->repository->getTempoMedioFaixas();

        // Transformamos o float em int explicitamente para calar o aviso
        $segundosInteiros = (int)round($segundosMedios);

        $minutos = floor($segundosInteiros / 60);
        $segundos = $segundosInteiros % 60;

        return sprintf("%02d:%02d", $minutos, $segundos);
    }

    public function getDadosAlbumMaisCaro() {
        $dados = $this->repository->getAlbumMaisCaro();
        
        if (!$dados) {
            return ['titulo' => 'N/A', 'preco' => 'R$ 0,00'];
        }

        return [
            'titulo' => $dados['titulo'],
            'preco' => 'R$ ' . number_format($dados['preco'], 2, ',', '.')
        ];
    }

    public function getDadosAlbumMaisLongo() {
        $dados = $this->repository->getAlbumMaisLongo();
        
        if (!$dados) return null;

        $segundos = $dados['tempo_total_segundos'];
        $horas = floor($segundos / 3600);
        $minutos = floor(($segundos % 3600) / 60);

        $tempoFormatado = $horas > 0 ? "{$horas}h {$minutos}m" : "{$minutos}m";

        return [
            'titulo' => $dados['titulo'],
            'duracao' => $tempoFormatado
        ];
    }

    public function getDadosAlbumMaisCurto() {
        $dados = $this->repository->getAlbumMaisCurto();
        
        if (!$dados) return null;

        $segundos = $dados['tempo_total_segundos'];
        $minutos = floor($segundos / 60);
        $segundosRestantes = $segundos % 60;

        return [
            'titulo' => $dados['titulo'],
            'duracao' => "{$minutos}m " . str_pad($segundosRestantes, 2, '0', STR_PAD_LEFT) . "s"
        ];
    }

    public function estatisticasSimples() {
        $maior = $this->repository->getMaiorMusica();
        $menor = $this->repository->getMenorMusica();

        return [
            'maior' => [
                'musica' => $maior['musica'] ?? 'N/A',
                'album'  => $maior['album'] ?? '---',
                'duracao' => isset($maior['duracao']) ? substr($maior['duracao'], 3) : '--:--'
            ],
            'menor' => [
                'musica' => $menor['musica'] ?? 'N/A',
                'album'  => $menor['album'] ?? '---',
                'duracao' => isset($menor['duracao']) ? substr($menor['duracao'], 3) : '--:--'
            ]
        ];
    }

    public function getDadosGraficoDecadas() {
        $dados = $this->repository->getDistribuicaoDecadas();
        
        $labels = [];
        $valores = [];

    foreach ($dados as $linha) {
        $labels[] = $linha['decada'] . 's';
        $valores[] = (int)$linha['total']; // Força ser inteiro aqui
    }

        return [
            'labels' => $labels,
            'datasets' => $valores
        ];
    }

    public function getDadosGraficoAquisicoes() {
        $dados = $this->repository->getAquisicoesPorAno();
        
        $labels = [];
        $valores = [];

        foreach ($dados as $linha) {
            $labels[] = $linha['ano'];
            $valores[] = (int)$linha['total'];
        }

        return [
            'labels' => $labels,
            'datasets' => $valores
        ];
    }
}

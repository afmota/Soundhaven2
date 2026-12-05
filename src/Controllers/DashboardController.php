<?php
namespace App\Controllers;

use App\Repositories\DashboardRepository;

class DashboardController {
    private $repository;

    public function __construct($pdo) {
        $this->repository = new DashboardRepository($pdo);
    }

    public function index() {
        $sugestaoDoDia = null;
        $cookieName = 'soundhaven_sugestao_diaria';

        if (!isset($_COOKIE[$cookieName])) {
            // Correção arquitetural: Agora busca direto do DashboardRepository usando a conexão correta
            $sugestaoDoDia = $this->repository->buscarSugestaoAleatoria();

            if ($sugestaoDoDia) {
                $segundosAteMeiaNoite = strtotime('tomorrow') - time();
                setcookie($cookieName, $sugestaoDoDia['album_id'], time() + $segundosAteMeiaNoite, '/');
            }
        }

        $stats = $this->repository->buscarDadosGerais();
        $ultimos = $this->repository->buscarUltimasAquisicoes(10);
        $aniversariantes = $this->repository->buscarAniversariantesDoDia();
        $topArtistas = $this->repository->buscarTopArtistas(5);
        $top_gravadoras = $this->repository->buscarTopGravadoras(5);
        $top_generos = $this->repository->buscarTopGeneros(5);
        $dados_formatos = $this->repository->buscarTotalPorFormato();
        $distribuicao_anos = $this->repository->buscarDistribuicaoPorAno();

        $viewData = [
            'total_albuns'      => $stats['total_albuns'] ?? 0,
            'total_lps'         => $stats['total_lps'] ?? 0,
            'total_cds'         => $stats['total_cds'] ?? 0,
            'total_artistas'    => $stats['total_artistas'] ?? 0,
            'total_gravadoras'  => $stats['total_gravadoras'] ?? 0,
            'total_anos'        => $stats['total_anos'] ?? 0,
            'ultimos_albuns'    => $ultimos,
            'aniversariantes'   => $aniversariantes,
            'top_artistas'      => $topArtistas,
            'top_gravadoras'    => $top_gravadoras,
            'top_generos'       => $top_generos,
            'dados_formatos'    => $dados_formatos,
            'distribuicao_anos' => $distribuicao_anos,
            'sugestaoDoDia'     => $sugestaoDoDia // Enviando a pérola com segurança para a View
        ];

        $this->render('dashboard/index', $viewData);
    }

    private function render($view, $data) {
        extract($data);
        require_once __DIR__ . "/../Views/{$view}.php";
    }

    public function getTopArtistasJson() {
        // Limpa qualquer saída anterior (erros ou HTML)
        if (ob_get_length()) ob_clean(); 
        
        $limit = (int)($_GET['limit'] ?? 10);
        $dados = $this->repository->buscarTopArtistas($limit);
        
        header('Content-Type: application/json');
        echo json_encode($dados);
        exit;
    }

    public function getTopGravadorasJson() {
        // Força o valor para inteiro para evitar erro no bindValue
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
        
        try {
            $dados = $this->repository->buscarTopGravadoras($limit);
            header('Content-Type: application/json');
            echo json_encode($dados);
        } catch (\Exception $e) {
            // Se der erro, vamos ver o que é no console
            header('HTTP/1.1 500 Internal Server Error');
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    public function buscarVideoYoutube() {
        if (ob_get_length()) ob_clean(); 
        
        $artista = $_GET['artista'] ?? '';
        $album = $_GET['album'] ?? '';
        
        if (empty($artista) || empty($album)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Parâmetros inválidos.']);
            exit;
        }
        
        $query = "{$artista} {$album}";
        $videoId = $this->searchYouTube($query);
        
        header('Content-Type: application/json');
        if ($videoId) {
            echo json_encode(['success' => true, 'videoId' => $videoId]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Álbum não encontrado no YouTube.']);
        }
        exit;
    }

    private function searchYouTube($query) {
        $url = "https://www.youtube.com/results?search_query=" . urlencode($query);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        
        $html = curl_exec($ch);
        curl_close($ch);
        
        if (preg_match('/"videoRenderer":.*?{"videoId":"([^"]+)"/s', $html, $match)) {
            return $match[1];
        }
        
        if (preg_match('/"videoId"\s*:\s*"([^"]+)"/', $html, $match)) {
            return $match[1];
        }
        
        return null;
    }
}

<?php
namespace App\Controllers;

use App\Services\AlbumService;
use App\Models\Artist;
use App\Models\Label;
use App\Models\Type;
use App\Models\Situation;

class LojaController {
    public function index() {
        $service = new AlbumService();
        $erro = null;

        // --- 1. PROCESSAMENTO DE AÇÕES (POST) ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            
            // AÇÃO: ATUALIZAR
            if ($action === 'update') {
                $id = filter_input(INPUT_POST, 'album_id', FILTER_VALIDATE_INT);
                if ($id && $service->atualizar($id, $_POST)) {
                    header("Location: " . $_SERVER['REQUEST_URI']);
                    exit;
                }
                $erro = "Erro ao atualizar o álbum.";
            }

            // AÇÃO: CRIAR NOVO
            if ($action === 'create') {
                if ($service->criarNovoAlbum($_POST)) {
                    header("Location: ?url=loja");
                    exit;
                }
                $erro = "Erro ao cadastrar novo álbum.";
            }

            // AÇÃO: DELETAR
            if ($action === 'delete') {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                if ($id) {
                    $service->deletar($id);
                    $parametrosRetorno = ['url' => 'loja'];
                    foreach (['titulo', 'artista_id', 'tipo_id', 'situacao_id'] as $filtro) {
                        if (isset($_GET[$filtro]) && is_scalar($_GET[$filtro])) {
                            $parametrosRetorno[$filtro] = (string)$_GET[$filtro];
                        }
                    }
                    $paginaRetorno = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
                    $parametrosRetorno['page'] = $paginaRetorno && $paginaRetorno > 0 ? $paginaRetorno : 1;

                    header('Location: index.php?' . http_build_query($parametrosRetorno));
                    exit;
                }
            }

            if ($action === 'import_csv') {
                if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
                    $arquivo = $_FILES['csv_file']['tmp_name'];
                    if ($service->importarCsv($arquivo)) {
                        // Sucesso!
                        header("Location: ?url=loja&msg=import_ok");
                    } else {
                        // Erro de processamento
                        header("Location: ?url=loja&msg=import_error");
                    }
                    exit;
                }
            }
        }

        // --- 2. PREPARAÇÃO DE DADOS PARA A VIEW (GET) ---
        
        // Filtros vindos da URL
        $filters = [
            'titulo'      => $_GET['titulo'] ?? '',
            'artista_id'  => $_GET['artista_id'] ?? '',
            'tipo_id'     => $_GET['tipo_id'] ?? '',
            'situacao_id' => $_GET['situacao_id'] ?? '',
        ];

        // Paginação e busca de itens via Service
        $paginaAtual = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
        $dadosPagina = $service->getListaPaginada($paginaAtual, $filters);

        // Variáveis para a Grid e Paginação
        $albuns        = $dadosPagina['itens'];
        $totalPaginas  = $dadosPagina['totalPaginas'];
        $paginaAtual   = $dadosPagina['paginaAtual'];
        $inicioPagina  = $dadosPagina['inicioPagina'];
        $fimPagina     = $dadosPagina['fimPagina'];

        // Dados para popular os Selects (Filtros, Edição e Inclusão do Modal)
        // Certifique-se de que o seu Modal em grid.php esteja usando estas variáveis
        $artistas   = Artist::all();
        $gravadoras = Label::all();
        $tipos      = Type::all();
        $situacoes  = Situation::all(true);

        // --- 3. RENDERIZAÇÃO ---
        include __DIR__ . '/../Views/loja/grid.php';
    }

    public function moverParaWishlist() {
        header('Content-Type: application/json');
        $albumId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$albumId) {
            echo json_encode(['success' => false, 'error' => 'ID de álbum inválido']);
            exit;
        }

        $service = new AlbumService();
        $sucesso = $service->marcarComoDesejado($albumId);
        
        echo json_encode(['success' => $sucesso]);
        exit;
    }
}

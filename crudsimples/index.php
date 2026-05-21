<!DOCTYPE html>
<html lang="pt-br" data-bs-theme="light">
<?php
// ============================================================
//  Mensagem de feedback
// ============================================================
$mensagem = "";

// ------------------------------------------------------------
// 1. Captura dados via POST ou GET
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id      = (isset($_POST["id"])      && $_POST["id"]      != "") ? $_POST["id"]      : "";
    $nome    = (isset($_POST["nome"])    && $_POST["nome"]    != "") ? $_POST["nome"]    : "";
    $email   = (isset($_POST["email"])   && $_POST["email"]   != "") ? $_POST["email"]   : "";
    // celular pode vir vazio – trataremos depois
    $celular = (isset($_POST["celular"]) && $_POST["celular"] != "") ? $_POST["celular"] : "";
} else {
    // Carrega o id via GET (para edição)
    $id      = (isset($_GET["id"])      && $_GET["id"]      != "") ? $_GET["id"]      : "";
    $nome    = NULL;
    $email   = NULL;
    $celular = "";
}

// ------------------------------------------------------------
// Função simples para formatar celular na exibição
// ------------------------------------------------------------
function formatarCelular($numero) {
    // Remove tudo que não for dígito
    $digitos = preg_replace('/\D/', '', $numero);
    $len = strlen($digitos);
    if ($len == 11) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7);
    } elseif ($len == 10) {
        return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6);
    }
    // Se não se encaixar, retorna o número original (ou vazio)
    return $numero;
}

try {
    include "banco.php";

    // ---------------------------------------------------------
    // AÇÃO: EDITAR - carrega os dados do registro
    // ---------------------------------------------------------
    if (isset($_REQUEST["act"]) && $_REQUEST["act"] == "edit" && $id != "") {
        $stmt = $conexao->prepare("SELECT * FROM contatos WHERE id = ?");
        $stmt->bindParam(1, $id);
        if ($stmt->execute()) {
            $rs = $stmt->fetch(PDO::FETCH_OBJ);
            if ($rs) {
                $nome    = $rs->nome;
                $email   = $rs->email;
                $celular = $rs->celular; // número puro, sem máscara
            } else {
                $mensagem = "Registro não encontrado.";
            }
        }
    }

    // ---------------------------------------------------------
    // AÇÃO: SALVAR (insert ou update) com upload de foto
    // ---------------------------------------------------------
    if (isset($_REQUEST["act"]) && $_REQUEST["act"] == "save" && $nome != "") {
        // Validação do e‑mail (obrigatório e formato)
        if ($email == "") {
            throw new Exception("O campo e‑mail é obrigatório.");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("E‑mail inválido! Corrija antes de salvar.");
        }

        // ---------- VALIDAÇÃO DO CELULAR (NÃO OBRIGATÓRIO) ----------
        // Se o campo foi preenchido, valida a quantidade de dígitos
        if ($celular !== "") {
            $apenasNumeros = preg_replace('/\D/', '', $celular);
            $tamanho = strlen($apenasNumeros);
            if ($tamanho != 10 && $tamanho != 11) {
                throw new Exception("Número de celular inválido. Informe DDD + 8 ou 9 dígitos.");
            }
            $celular = $apenasNumeros; // salva apenas os números
        } else {
            // Campo vazio: define como NULL para o banco
            $celular = NULL;
        }

        // ---------- Processamento da foto ----------
        $foto_nome = null;
        if (isset($_FILES["foto"]) && $_FILES["foto"]["error"] === UPLOAD_ERR_OK) {
            $arquivo   = $_FILES["foto"];
            $extensoes = ["jpg", "jpeg", "png", "webp"];
            $extensao  = strtolower(pathinfo($arquivo["name"], PATHINFO_EXTENSION));

            if (!in_array($extensao, $extensoes)) {
                throw new Exception("Formato de imagem não permitido. Use JPG, PNG ou WEBP.");
            }

            $novo_nome = uniqid("img_") . "." . $extensao;
            $destino   = "img/" . $novo_nome;
            if (!move_uploaded_file($arquivo["tmp_name"], $destino)) {
                throw new Exception("Erro ao mover o arquivo para a pasta img.");
            }
            $foto_nome = $novo_nome;
        }

        // ---------- SQL ----------
        if ($id == "") {
            $stmt = $conexao->prepare("INSERT INTO contatos (nome, email, celular, foto) VALUES (?, ?, ?, ?)");
            $stmt->bindParam(1, $nome);
            $stmt->bindParam(2, $email);
            $stmt->bindParam(3, $celular);
            $stmt->bindParam(4, $foto_nome);
        } else {
            if ($foto_nome !== null) {
                $stmt = $conexao->prepare("UPDATE contatos SET nome=?, email=?, celular=?, foto=? WHERE id=?");
                $stmt->bindParam(1, $nome);
                $stmt->bindParam(2, $email);
                $stmt->bindParam(3, $celular);
                $stmt->bindParam(4, $foto_nome);
                $stmt->bindParam(5, $id);
            } else {
                $stmt = $conexao->prepare("UPDATE contatos SET nome=?, email=?, celular=? WHERE id=?");
                $stmt->bindParam(1, $nome);
                $stmt->bindParam(2, $email);
                $stmt->bindParam(3, $celular);
                $stmt->bindParam(4, $id);
            }
        }

        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                $mensagem = ($id == "") ? "Contato cadastrado com sucesso!" : "Contato atualizado com sucesso!";
                $id      = null;
                $nome    = null;
                $email   = null;
                $celular = "";
            } else {
                throw new Exception("Nenhuma linha afetada. Verifique os dados.");
            }
        } else {
            throw new Exception("Erro ao executar a operação.");
        }
    }

    // ---------------------------------------------------------
    // AÇÃO: DELETAR
    // ---------------------------------------------------------
    if (isset($_REQUEST["act"]) && $_REQUEST["act"] == "del" && $id != "") {
        $stmt = $conexao->prepare("DELETE FROM contatos WHERE id = ?");
        $stmt->bindParam(1, $id);
        if ($stmt->execute()) {
            if ($stmt->rowCount() > 0) {
                $mensagem = "Contato excluído com sucesso!";
            } else {
                throw new Exception("Registro não encontrado para exclusão.");
            }
        } else {
            throw new Exception("Erro ao excluir.");
        }
        header("Location: index.php?msg=" . urlencode($mensagem));
        exit;
    }

    // Se veio mensagem via GET (após redirecionamento)
    if (isset($_GET["msg"])) {
        $mensagem = $_GET["msg"];
    }

} catch (Exception $e) {
    $mensagem = $e->getMessage();
}
?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agenda de Contatos – CRUD PDO</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>

<body>
    <!-- ==================== NAVBAR ==================== -->
    <nav class="navbar navbar-expand-lg bg-body-tertiary shadow-sm mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1">
                <i class="bi bi-person-lines-fill me-2"></i>Agenda de Contatos
            </span>
            <button class="btn btn-outline-secondary btn-sm" id="toggleTema" type="button">
                <i class="bi bi-moon-stars-fill" id="iconeTema"></i>
                <span id="textoTema">Modo escuro</span>
            </button>
        </div>
    </nav>

    <main class="container py-2">

        <!-- ==================== MENSAGENS ==================== -->
        <?php if ($mensagem): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <?php echo $mensagem; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        <?php endif; ?>

        <!-- ==================== FORMULÁRIO ==================== -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h2 class="card-title mb-3">
                    <?php echo ($id == "") ? "Novo contato" : "Editar contato"; ?>
                </h2>
                <form action="?act=save" method="POST" enctype="multipart/form-data" name="form1">
                    <input type="hidden" name="id" value="<?php echo isset($id) ? $id : ''; ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nome" class="form-label">Nome:</label>
                            <input type="text" class="form-control" id="nome" name="nome" required
                                   value="<?php echo isset($nome) ? $nome : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">E-mail:</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?php echo isset($email) ? $email : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="celular" class="form-label">Celular:</label>
                            <!-- Campo não obrigatório, mas com validação de formato caso preenchido -->
                            <input type="tel" class="form-control" id="celular" name="celular"
                                   placeholder="(99) 99999-9999" maxlength="15"
                                   pattern="\(\d{2}\) \d{4,5}-\d{4}"
                                   value="<?php echo isset($celular) ? $celular : ''; ?>">
                            <small class="text-muted">DDD + 8 ou 9 dígitos (opcional)</small>
                        </div>
                        <div class="col-md-6">
                            <label for="foto" class="form-label">Foto:</label>
                            <input type="file" class="form-control" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                            <small class="text-muted">Formatos aceitos: JPG, PNG ou WEBP</small>
                        </div>
                    </div>

                    <div class="mt-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Salvar
                        </button>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-plus-circle"></i> Novo
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- ==================== TABELA DE CONTATOS ==================== -->
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">Lista de contatos</h5>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Foto</th>
                                <th>Nome</th>
                                <th>E-mail</th>
                                <th>Celular</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            try {
                                $stmt = $conexao->prepare("SELECT * FROM contatos ORDER BY nome");
                                if ($stmt->execute()) {
                                    while ($rs = $stmt->fetch(PDO::FETCH_OBJ)) {
                                        // Inicializa a variável da foto como vazia
                                        $fotoHtml = "";

                                        // Se existir foto, monta a tag <img>
                                        if (!empty($rs->foto) && file_exists("img/" . $rs->foto)) {
                                            $fotoHtml = "<img src='img/{$rs->foto}' alt='Foto' 
                                                         style='width:90px; height:120px; object-fit:cover; 
                                                                border-radius:6px; box-shadow:0 2px 6px rgba(0,0,0,0.1);'>";
                                        }
                                        // Se não existir foto, $fotoHtml continua como "", célula ficará vazia

                                        // Formata o celular para exibição (se não for vazio)
                                        $celularFormatado = !empty($rs->celular) ? formatarCelular($rs->celular) : "";
                                        
                                        echo "<tr>";
                                        echo "<td class='text-center'>{$fotoHtml}</td>"; // se vazia, apenas um td vazio
                                        echo "<td>{$rs->nome}</td>";
                                        echo "<td>{$rs->email}</td>";
                                        echo "<td>{$celularFormatado}</td>";
                                        echo "<td class='text-center text-nowrap'>";
                                        echo "<a href='?act=edit&id={$rs->id}' class='btn btn-sm btn-outline-warning me-1' title='Editar'>";
                                        echo "<i class='bi bi-pencil-square'></i>";
                                        echo "</a>";
                                        echo "<button type='button' class='btn btn-sm btn-outline-danger' 
                                                data-bs-toggle='modal' 
                                                data-bs-target='#confirmDeleteModal' 
                                                data-id='{$rs->id}' 
                                                data-nome='{$rs->nome}'
                                                title='Excluir'>";
                                        echo "<i class='bi bi-trash'></i>";
                                        echo "</button>";
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='text-center'>Nenhum contato encontrado.</td></tr>";
                                }
                            } catch (Exception $e) {
                                echo "<tr><td colspan='5' class='text-center text-danger'>Erro ao carregar dados: {$e->getMessage()}</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>

    <!-- ==================== MODAL DE EXCLUSÃO ==================== -->
    <?php include "modal.php"; ?>

    <script src="js/bootstrap.bundle.min.js"></script>

    <!-- Script para o modal de confirmação -->
    <script>
        const deleteModal = document.getElementById('confirmDeleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nome = button.getAttribute('data-nome');
            document.getElementById('nomeExcluir').textContent = nome;
            document.getElementById('confirmDeleteBtn').href = '?act=del&id=' + id;
        });
    </script>

    <!-- Script para máscara de celular (aplica apenas se houver conteúdo) -->
    <script>
        document.getElementById('celular').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, ''); // remove tudo que não for dígito
            if (value.length > 11) value = value.slice(0, 11); // limita a 11 dígitos
            if (value.length === 0) {
                e.target.value = ''; // campo vazio permanece vazio
                return;
            }
            // Aplica a máscara conforme o comprimento
            if (value.length <= 2) {
                e.target.value = value.replace(/(\d{0,2})/, '($1');
            } else if (value.length <= 7) {
                e.target.value = value.replace(/(\d{2})(\d{0,5})/, '($1) $2');
            } else {
                e.target.value = value.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3');
            }
        });
    </script>

    <!-- Script para alternância de tema (claro/escuro) -->
    <script>
        (function() {
            const html = document.documentElement;
            const btn = document.getElementById('toggleTema');
            const icone = document.getElementById('iconeTema');
            const texto = document.getElementById('textoTema');

            const temaSalvo = localStorage.getItem('tema');
            if (temaSalvo === 'dark') {
                html.setAttribute('data-bs-theme', 'dark');
                icone.className = 'bi bi-sun-fill';
                texto.textContent = 'Modo claro';
            }

            btn.addEventListener('click', () => {
                if (html.getAttribute('data-bs-theme') === 'dark') {
                    html.setAttribute('data-bs-theme', 'light');
                    icone.className = 'bi bi-moon-stars-fill';
                    texto.textContent = 'Modo escuro';
                    localStorage.setItem('tema', 'light');
                } else {
                    html.setAttribute('data-bs-theme', 'dark');
                    icone.className = 'bi bi-sun-fill';
                    texto.textContent = 'Modo claro';
                    localStorage.setItem('tema', 'dark');
                }
            });
        })();
    </script>
</body>
</html>
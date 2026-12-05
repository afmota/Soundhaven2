    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <script>
        (() => {
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(form => {
                    if (!form.querySelector('input[name="_csrf"]')) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = '_csrf';
                        input.value = token;
                        form.appendChild(input);
                    }
                });
            });
            const fetchOriginal = window.fetch.bind(window);
            window.fetch = (resource, options = {}) => {
                const method = (options.method || (resource instanceof Request ? resource.method : 'GET')).toUpperCase();
                if (method !== 'GET' && method !== 'HEAD' && token) {
                    const headers = new Headers(options.headers || (resource instanceof Request ? resource.headers : undefined));
                    headers.set('X-CSRF-Token', token);
                    options = { ...options, headers };
                }
                return fetchOriginal(resource, options);
            };
        })();
    </script>
    <header class="main-header">
        <div class="nav-content">
            <a href="?url=dashboard" class="header-logo-container">
                <img src="assets/images/SoundHaven.png" alt="Logo SoundHaven" class="header-logo-img">
                <div class="header-logo-text">
                    <span class="logo-main-title">SoundHaven</span>
                    <span class="logo-subtitle">Acervo Digital</span>
                </div>
            </a>
            
            <div class="header-right-menu">
                <div class="profile-dropdown-container" id="profileDropdown">
                    <div class="profile-avatar-trigger" id="avatarTrigger"> 
                        <img src="assets/images/default-avatar.png" alt="Perfil" class="profile-avatar">
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>

                    <nav class="dropdown-menu" id="myDropdown">
                        <ul>
                            <li><a href="?url=dashboard"><i class="fas fa-home"></i> Dashboard</a></li>
                            <li><a href="?url=colecao"><i class="fas fa-list-alt"></i> Minha Coleção</a></li>
                            <li><a href="?url=artistas"><i class="fas fa-microphone-lines"></i> Artistas</a></li>
                            <li><a href="?url=loja"><i class="fas fa-store"></i> Loja</a></li>
                            <li class="separator"></li>
                            <li><a href="?url=perfil"><i class="fas fa-user-circle"></i> Meu Perfil</a></li>
                            <li><a href="?url=relatorios"><i class="fas fa-file-pdf"></i> Relatórios</a></li>
                            <li><a href="?url=logout" class="logout-link"><i class="fas fa-sign-out-alt"></i> Sair</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </header>

<div id="sidebar" class="active">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header position-relative">
            <div class="d-flex justify-content-between align-items-center">
                <div class="logo">
                    <a href="#"><img src="{{ asset('assets/images/logo.png')}}" alt="Logo"></a>
                </div>
                <div class="theme-toggle d-flex gap-2 align-items-center mt-2 d-none">
                    <div class="form-check form-switch fs-6">
                        <input class="form-check-input me-0" type="checkbox" id="toggle-dark">
                        <label class="form-check-label"></label>
                    </div>
                </div>
                <div class="sidebar-toggler x">
                    <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
                </div>
            </div>
        </div>

        <div class="sidebar-menu">
            @php
                $current_route = request()->route() ? request()->route()->getName() : '';
                $isAutoEnchereSection = str_contains($current_route, 'nadoautoenchere') || str_contains($current_route, 'nadoautoencherebid');
            @endphp

            <ul class="menu">
                {{-- ✅ If on Auto Enchère section: show simplified sidebar --}}
                @if ($isAutoEnchereSection)
                    <li @class(['sidebar-item', 'active' => str_contains($current_route, 'nadoautoenchere')])>
                        <a href="{{ route('admin.nadoautoenchere.index') }}" class="sidebar-link">
                            <i class="bi bi-car-front"></i>
                            <span>Auto Enchère</span>
                        </a>
                    </li>

                    <li @class(['sidebar-item', 'active' => str_contains($current_route, 'nadoautoencherebid')])>
                        <a href="{{ route('admin.nadoautoencherebid.index') }}" class="sidebar-link">
                            <i class="bi bi-cash-coin"></i>
                            <span>Offres Auto Enchère</span>
                        </a>
                    </li>

                    <li @class(['sidebar-item', 'active' => request()->routeIs('admin.nadoautoenchere.sellRequests')])>
                        <a href="{{ route('admin.nadoautoenchere.sellRequests') }}" class="sidebar-link">
                            <i class="bi bi-truck"></i>
                            <span>Demandes de vente</span>
                        </a>
                    </li>

                    <li @class(['sidebar-item', 'active' => request()->routeIs('admin.nadoautoenchere.clients') && request('role') === 'acheteur'])>
                        <a href="{{ route('admin.nadoautoenchere.clients', ['role' => 'acheteur']) }}" class="sidebar-link">
                            <i class="bi bi-cart"></i>
                            <span>Clients Acheteur</span>
                        </a>
                    </li>

                    <li @class(['sidebar-item', 'active' => request()->routeIs('admin.nadoautoenchere.clients') && request('role') === 'vendeur'])>
                        <a href="{{ route('admin.nadoautoenchere.clients', ['role' => 'vendeur']) }}" class="sidebar-link">
                            <i class="bi bi-tag"></i>
                            <span>Clients Vendeur</span>
                        </a>
                    </li>

                {{-- ✅ Otherwise: show the normal full admin sidebar --}}
                @else
                    {{-- Visible aux admins (tout) et aux « members » selon leurs modules (admin_can). --}}
                    <li @class(['sidebar-item', 'active' => request()->routeIs('admin.dashboard')])>
                        <a href="{{ route('admin.dashboard') }}" class='sidebar-link'>
                            <i class="bi bi-grid-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    {{-- Annonces --}}
                    @if(admin_can('annonces'))
                    <li @class(['sidebar-item','has-sub', 'active' => str_contains($current_route , "annonces.")])>
                        <a href="#" class='sidebar-link'>
                            <i class="bi bi-box"></i>
                            <span>Annonces</span>
                        </a>
                        <ul @class(['submenu', 'active' => str_contains($current_route , "annonces.")])>
                            <li @class(['submenu-item', 'active' => request()->routeIs('admin.annonces.index')])>
                                <a href="{{ route('admin.annonces.index') }}">List</a>
                            </li>
                            <li @class(['submenu-item', 'active' => request()->routeIs('admin.annonces.approval')])>
                                <a href="{{ route('admin.annonces.approval') }}">En attente</a>
                            </li>
                            <li @class(['submenu-item', 'active' => request()->routeIs('admin.annonces.create')])>
                                <a href="{{ route('admin.annonces.create') }}">New</a>
                            </li>
                            @if(admin_can('dms'))
                            <li @class(['submenu-item', 'active' => request()->routeIs('admin.annonces.stock')])>
                                <a href="{{ route('admin.annonces.stock') }}">📋 Stock DMS</a>
                            </li>
                            @endif
                        </ul>
                    </li>
                    @endif

                    {{-- Demandes --}}
                    @if(admin_can('demandes'))
                    <li @class(['sidebar-item', 'active' => str_contains($current_route , "demandes.")])>
                        <a href="{{ route('admin.demandes.index') }}" class='sidebar-link'>
                            <i class="bi bi-megaphone"></i>
                            <span>Demandes</span>
                        </a>
                    </li>
                    @endif

                    {{-- Situation légale (opposition NARSA) --}}
                    @if(feature_on('legalcheck.enabled') && admin_can('legalchecks'))
                    <li @class(['sidebar-item', 'active' => str_contains($current_route , "legalchecks.")])>
                        <a href="{{ route('admin.legalchecks.index') }}" class='sidebar-link'>
                            <i class="bi bi-shield-check"></i>
                            <span>Situation légale</span>
                        </a>
                    </li>
                    @endif

                    {{-- WhatsApp Inbox --}}
                    @if(feature_on('argus.enabled') && admin_can('settings'))
                    <li @class(['sidebar-item', 'active' => str_starts_with((string) $current_route, 'admin.argus.')])>
                        <a href="{{ route('admin.argus.index') }}" class='sidebar-link'>
                            <i class="bi bi-graph-up-arrow text-primary"></i>
                            <span>Argus Nado</span>
                        </a>
                    </li>
                    @endif

                    @if(feature_on('whatsapp.enabled'))
                    @if(admin_can('whatsapp'))
                    @php
                        $waUnread = \App\Models\WhatsAppConversation::sum('unread_count');
                    @endphp
                    <li @class(['sidebar-item has-sub', 'active' => str_contains($current_route , "whatsapp.")])>
                        <a href="#" class='sidebar-link'>
                            <i class="bi bi-whatsapp text-success"></i>
                            <span>WhatsApp
                                @if($waUnread > 0)
                                    <span class="badge bg-success ms-1">{{ $waUnread }}</span>
                                @endif
                            </span>
                        </a>
                        <ul class="submenu">
                            <li class="submenu-item {{ $current_route === 'admin.whatsapp.index' ? 'active' : '' }}">
                                <a href="{{ route('admin.whatsapp.index') }}" class="submenu-link">Inbox</a>
                            </li>
                            <li class="submenu-item {{ str_contains($current_route, 'admin.whatsapp.pros.') ? 'active' : '' }}">
                                <a href="{{ route('admin.whatsapp.pros.index') }}" class="submenu-link">Pros WhatsApp</a>
                            </li>
                            <li class="submenu-item {{ str_contains($current_route, 'admin.whatsapp.broadcasts.') ? 'active' : '' }}">
                                <a href="{{ route('admin.whatsapp.broadcasts.index') }}" class="submenu-link">Diffusions</a>
                            </li>
                            <li class="submenu-item {{ str_contains($current_route, 'admin.whatsapp.templates.') ? 'active' : '' }}">
                                <a href="{{ route('admin.whatsapp.templates.index') }}" class="submenu-link">Templates</a>
                            </li>
                        </ul>
                    </li>
                    @endif
                    @if(admin_can('settings'))
                    <li @class(['sidebar-item', 'active' => str_contains($current_route , "integrations.")])>
                        <a href="{{ route('admin.integrations.index') }}" class='sidebar-link'>
                            <i class="bi bi-plug-fill"></i>
                            <span>Intégrations</span>
                        </a>
                    </li>
                    @endif
                    @endif

                    {{-- Clients --}}
                    @if(admin_can('clients'))
           <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "clients.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-people"></i>
            <span>Clients</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "clients.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.clients.index')])>
                <a href="{{ route("admin.clients.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.clients.approval')])>
    <a href="{{ route('admin.clients.approval') }}">En attente</a>
</li>

            <li @class(['submenu-item', 'active' => request()->routeIs('admin.clients.create')])>
                <a href="{{ route("admin.clients.create") }}">New</a>
            </li>
        </ul>
    </li>
                    @endif

    @if(admin_can('ventes'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "ventes.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-car-front"></i>
            <span>Ventes professionnels B2B</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "ventes.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.ventes.index')])>
                <a href="{{ route("admin.ventes.index") }}">List</a>
            </li>
        </ul>
    </li>
    @endif
    @if(admin_can('reprises'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "reprises.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-arrow-left-right"></i>
            <span>Reprises</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "reprises.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.reprises.index')])>
                <a href="{{ route("admin.reprises.index") }}">List</a>
            </li>
        </ul>
    </li>
    @endif
    @if(admin_can('finances'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "finances.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-cash"></i>
            <span>Financement</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "finances.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.finances.index')])>
                <a href="{{ route("admin.finances.index") }}">List</a>
            </li>
        </ul>
    </li>
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "FinancementSettings.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-cash"></i>
            <span>Parametres de Financement</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "FinancementSettings.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.FinancementSettings.index')])>
                <a href="{{ route("admin.FinancementSettings.index") }}">List</a>
            </li>
        </ul>
    </li>
    @endif
    <!-- <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "offres.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-coin"></i>
            <span>offres</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "offres.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.offres.index')])>
                <a href="{{ route("admin.offres.index") }}">List</a>
            </li>
        </ul>
    </li> -->

    @if(admin_can('catalogue'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "brands.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-inbox"></i>
            <span>Brands</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "brands.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('brands.index')])>
                <a href="{{ route("admin.brands.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.brands.create')])>
                <a href="{{ route("admin.brands.create") }}">New</a>
            </li>
        </ul>
    </li>

    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "models.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-diagram-3"></i>
            <span>Models</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "models.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.models.index')])>
                <a href="{{ route("admin.models.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.models.create')])>
                <a href="{{ route("admin.models.create") }}">New</a>
            </li>
        </ul>
    </li>
    @endif
    {{-- stories  --}}
    @if(admin_can('contenu'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "stories.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-diagram-3"></i>
            <span>Stories</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "stories.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.stories.index')])>
                <a href="{{ route("admin.stories.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.stories.create')])>
                <a href="{{ route("admin.stories.create") }}">New</a>
            </li>
        </ul>
    </li>

    {{-- Social Posts (TikTok / Instagram) --}}
    <li @class(['sidebar-item','has-sub', 'active' => str_contains($current_route, 'social-posts.')]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-instagram"></i>
            <span>Mur social</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains($current_route, 'social-posts.')]) >
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.social-posts.index')])>
                <a href="{{ route('admin.social-posts.index') }}">Liste</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.social-posts.create')])>
                <a href="{{ route('admin.social-posts.create') }}">Nouveau</a>
            </li>
        </ul>
    </li>
    @endif

    @if(admin_can('catalogue'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "ville.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-pin-map"></i>
            <span>Ville</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "ville.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.ville.index')])>
                <a href="{{ route("admin.ville.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.ville.create')])>
                <a href="{{ route("admin.ville.create") }}">New</a>
            </li>
        </ul>
    </li>

    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "colors.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-palette"></i>
            <span>Couleurs</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "colors.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.colors.index')])>
                <a href="{{ route("admin.colors.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.colors.create')])>
                <a href="{{ route("admin.colors.create") }}">New</a>
            </li>
        </ul>
    </li>
    @endif

    @if(admin_can('publicite'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "videoads.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-film"></i>
            <span>Video ads</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "videoads.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.videoads.index')])>
                <a href="{{ route("admin.videoads.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.videoads.create')])>
                <a href="{{ route("admin.videoads.create") }}">New</a>
            </li>
        </ul>
    </li>
    @endif

    @if(admin_can('contenu'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "imgslider.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-file-easel"></i>
            <span>Image slider</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "imgslider.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.imgslider.index')])>
                <a href="{{ route("admin.imgslider.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.imgslider.create')])>
                <a href="{{ route("admin.imgslider.create") }}">New</a>
            </li>
        </ul>
    </li>


    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "songs.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-broadcast"></i>
            <span>Nado Radio</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "songs.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.songs.index')])>
                <a href="{{ route("admin.songs.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.songs.create')])>
                <a href="{{ route("admin.songs.create") }}">New</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.community.episodes.index')])>
                <a href="{{ route("admin.community.episodes.index") }}">Épisodes / Podcast</a>
            </li>
        </ul>
    </li>


    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "community.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-chat-square-heart"></i>
            <span>Communauté</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "community.")]) >
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.community.seller-reviews.index')])>
                <a href="{{ route("admin.community.seller-reviews.index") }}">Avis vendeurs</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.community.questions.index')])>
                <a href="{{ route("admin.community.questions.index") }}">Questions / réponses</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.community.guides.index')])>
                <a href="{{ route("admin.community.guides.index") }}">Guides modèles (blog)</a>
            </li>
        </ul>
    </li>
    @endif


    @if(admin_can('annonces'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "entretiens.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-people"></i>
            <span>entretiens</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "entretiens.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.entretiens.index')])>
                <a href="{{ route("admin.entretiens.index") }}">List</a>
            </li>

        </ul>
    </li>
    @endif

    @if(admin_can('contenu'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "avistext.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-file-earmark-font"></i>
            <span>Avis text</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "avistext.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.avistext.index')])>
                <a href="{{ route("admin.avistext.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.avistext.create')])>
                <a href="{{ route("admin.avistext.create") }}">New</a>
            </li>
        </ul>
    </li>

    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "avisvideos.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-file-earmark-play"></i>
            <span>Avis video</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "avisvideos.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.avisvideos.index')])>
                <a href="{{ route("admin.avis-vd.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.avisvideos.create')])>
                <a href="{{ route("admin.avis-vd.create") }}">New</a>
            </li>
        </ul>
    </li>
    @endif
    @if(admin_can('users'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "users.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-people"></i>
            <span>Users</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "users.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('users.index')])>
                <a href="{{ route("admin.users.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('users.create')])>
                <a href="{{ route("admin.users.create") }}">New</a>
            </li>
        </ul>
    </li>
    @endif
    @if(admin_can('publicite'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "publications.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-people"></i>
            <span>Publications</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "publications.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('publications.index')])>
                <a href="{{ route("admin.publications.index") }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('publications.create')])>
                <a href="{{ route("admin.publications.create") }}">New</a>
            </li>
        </ul>
    </li>
    @endif
    @if(admin_can('encheres'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains( $current_route , "autoenchere.")]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-people"></i>
            <span>Offres</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains( $current_route , "autoenchere.")]) >
            <li  @class(['submenu-item', 'active' => request()->routeIs('admin.autoenchere.index')])>
                <a href="{{ route("admin.autoenchere.index") }}">List</a>
            </li>
            <!-- <li @class(['submenu-item', 'active' => request()->routeIs('admin.autoenchere.create')])>
                <a href="{{ route("admin.autoenchere.create") }}">New</a>
            </li> -->
        </ul>
    </li>
    @endif

    @if(admin_can('discussions'))
    <li @class(['sidebar-item', 'active' => str_contains($current_route, 'discussions.')])>
        <a href="{{ route('admin.discussions.index') }}" class="sidebar-link">
            <i class="bi bi-chat-dots-fill"></i>
            <span>Discussions</span>
        </a>
    </li>
    @endif

    @if(admin_can('estimations'))
    <li @class(['sidebar-item', 'active' => str_contains($current_route, 'estimations.')])>
        <a href="{{ route('admin.estimations.index') }}" class="sidebar-link">
            <i class="bi bi-calculator-fill"></i>
            <span>Estimations</span>
        </a>
    </li>
    @endif

    {{-- Demandes expert (popup "Expert NADO" + contact) --}}
    @if(admin_can('demandes'))
    @php
        $expertNew = \Illuminate\Support\Facades\Schema::hasTable('demande_experts')
            ? \App\Models\DemandeExpert::where('status', 'new')->count()
            : 0;
    @endphp
    <li @class(['sidebar-item', 'active' => str_contains($current_route, 'demandeexperts.')])>
        <a href="{{ route('admin.demandeexperts.index') }}" class="sidebar-link">
            <i class="bi bi-person-badge"></i>
            <span>Demandes expert
                @if($expertNew > 0)
                    <span class="badge bg-danger ms-1">{{ $expertNew }}</span>
                @endif
            </span>
        </a>
    </li>
    @endif

    {{-- Blog / Articles --}}
    @if(admin_can('contenu'))
    <li @class(['sidebar-item','has-sub', 'active' => str_contains($current_route, 'articles.')]) >
        <a href="#" class='sidebar-link'>
            <i class="bi bi-journal-text"></i>
            <span>Blog</span>
        </a>
        <ul @class(['submenu', 'active' => str_contains($current_route, 'articles.')]) >
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.articles.index')])>
                <a href="{{ route('admin.articles.index') }}">List</a>
            </li>
            <li @class(['submenu-item', 'active' => request()->routeIs('admin.articles.create')])>
                <a href="{{ route('admin.articles.create') }}">New</a>
            </li>
        </ul>
    </li>
    @endif

    {{-- Configuration du marketplace (prix, taux, modules) --}}
    @if(admin_can('settings'))
    <li @class(['sidebar-item', 'active' => str_contains($current_route, 'settings.')])>
        <a href="{{ route('admin.settings.index') }}" class="sidebar-link">
            <i class="bi bi-gear-fill"></i>
            <span>Configuration</span>
        </a>
    </li>
    @endif

    {{-- 🔹 End of Admin Sidebar --}}
@endif
            </ul>
        </div>
    </div>

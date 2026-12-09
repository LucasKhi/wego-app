/**
 * Fonte única da verdade de rotas no front-end, espelhando `App\Support\AppRoutes`.
 */

export const APP_ROUTES = Object.freeze({
    WELCOME: '/',
    DESIGN_SYSTEM: '/sistema-de-design',

    // Autenticação e Verificação
    LOGIN: '/entrar',
    REGISTER: '/cadastro',
    PASSWORD_REQUEST: '/esqueci-minha-senha',
    PASSWORD_EMAIL: '/esqueci-minha-senha',
    PASSWORD_RESET: '/redefinir-senha/{token}',
    PASSWORD_STORE: '/redefinir-senha',
    VERIFICATION_NOTICE: '/verificar-email',
    VERIFICATION_CODE_VERIFY: '/verificar-email/codigo',
    VERIFICATION_VERIFY: '/verificar-email/{id}/{hash}',
    VERIFICATION_SEND: '/verificar-email/reenviar',
    PASSWORD_CONFIRM: '/confirmar-senha',
    PASSWORD_UPDATE: '/alterar-senha',
    LOGOUT: '/sair',

    // Painel e Rotinas
    DASHBOARD: '/painel',
    ROUTINES_INDEX: '/minhas-rotinas',
    ROUTINES_STORE: '/minhas-rotinas',
    ROUTINES_UPDATE: '/minhas-rotinas/{routine}',
    ROUTINES_TOGGLE: '/minhas-rotinas/{routine}/alternar',
    ROUTINES_DESTROY: '/minhas-rotinas/{routine}',

    // Busca e Compatibilidade de Caronas
    MATCHES_INDEX: '/buscar-caronas',
    MATCHES_PREVIEW: '/buscar-caronas/previa',
    MATCHES_SHOW: '/buscar-caronas/{routine}',

    // Solicitações de Carona
    RIDE_REQUESTS_STORE: '/solicitacoes-carona',
    RIDE_REQUESTS_IMMEDIATE: '/solicitacoes-carona/imediata',
    RIDE_REQUESTS_SHOW: '/solicitacoes-carona/{rideRequest}',
    RIDE_REQUESTS_RESPOND: '/solicitacoes-carona/{rideRequest}/responder',

    // Agenda e Viagens
    RIDES_INDEX: '/minhas-caronas',
    RIDE_TRIPS_SHOW: '/viagens/{rideTrip}',
    RIDE_TRIPS_CONFIRM: '/viagens/{rideTrip}/confirmar',
    RIDE_TRIPS_ARRIVE: '/viagens/{rideTrip}/chegou',
    RIDE_TRIPS_BOARD: '/viagens/{rideTrip}/embarcar',
    RIDE_TRIPS_CANCEL: '/viagens/{rideTrip}/cancelar',
    RIDE_TRIPS_COMPLETE: '/viagens/{rideTrip}/concluir',

    // Avaliações e Ocorrências
    REVIEWS_STORE: '/avaliacoes',
    INCIDENTS_STORE: '/ocorrencias',

    // Perfil
    PROFILE_EDIT: '/perfil',
    PROFILE_UPDATE: '/perfil',
    PROFILE_DESTROY: '/perfil',
    PROFILE_SETTINGS: '/perfil/configuracoes',
    PROFILE_PREFERENCES_UPDATE: '/perfil/preferencias',
    PROFILE_ROUTINES: '/perfil/rotinas',
    PROFILE_HISTORY: '/perfil/historico',
    PROFILE_HELP: '/perfil/ajuda',

    // Administração (RBAC: ADMIN)
    ADMIN_DASHBOARD: '/painel-admin',
    ADMIN_USERS_ROLE: '/painel-admin/usuarios/{user}/papel',
    ADMIN_ROUTINES_TOGGLE: '/painel-admin/caronas/{routine}/alternar',
    ADMIN_PRICING_UPDATE: '/painel-admin/precificacao',
});

export const ROUTE_NAMES = Object.freeze({
    WELCOME: 'welcome',
    DESIGN_SYSTEM: 'design-system',

    LOGIN: 'login',
    REGISTER: 'register',
    PASSWORD_REQUEST: 'password.request',
    PASSWORD_EMAIL: 'password.email',
    PASSWORD_RESET: 'password.reset',
    PASSWORD_STORE: 'password.store',
    VERIFICATION_NOTICE: 'verification.notice',
    VERIFICATION_CODE_VERIFY: 'verification.code.verify',
    VERIFICATION_VERIFY: 'verification.verify',
    VERIFICATION_SEND: 'verification.send',
    PASSWORD_CONFIRM: 'password.confirm',
    PASSWORD_UPDATE: 'password.update',
    LOGOUT: 'logout',

    DASHBOARD: 'dashboard',
    ROUTINES_INDEX: 'routines.index',
    ROUTINES_STORE: 'routines.store',
    ROUTINES_UPDATE: 'routines.update',
    ROUTINES_TOGGLE: 'routines.toggle',
    ROUTINES_DESTROY: 'routines.destroy',

    MATCHES_INDEX: 'matches.index',
    MATCHES_PREVIEW: 'matches.preview',
    MATCHES_SHOW: 'matches.show',

    RIDE_REQUESTS_STORE: 'ride-requests.store',
    RIDE_REQUESTS_IMMEDIATE: 'ride-requests.immediate',
    RIDE_REQUESTS_SHOW: 'ride-requests.show',
    RIDE_REQUESTS_RESPOND: 'ride-requests.respond',

    RIDES_INDEX: 'rides.index',
    RIDE_TRIPS_SHOW: 'ride-trips.show',
    RIDE_TRIPS_CONFIRM: 'ride-trips.confirm',
    RIDE_TRIPS_ARRIVE: 'ride-trips.arrive',
    RIDE_TRIPS_BOARD: 'ride-trips.board',
    RIDE_TRIPS_CANCEL: 'ride-trips.cancel',
    RIDE_TRIPS_COMPLETE: 'ride-trips.complete',

    REVIEWS_STORE: 'reviews.store',
    INCIDENTS_STORE: 'incidents.store',

    PROFILE_EDIT: 'profile.edit',
    PROFILE_UPDATE: 'profile.update',
    PROFILE_DESTROY: 'profile.destroy',
    PROFILE_SETTINGS: 'profile.settings',
    PROFILE_PREFERENCES_UPDATE: 'profile.preferences.update',
    PROFILE_ROUTINES: 'profile.routines',
    PROFILE_HISTORY: 'profile.history',
    PROFILE_HELP: 'profile.help',

    ADMIN_DASHBOARD: 'admin.dashboard',
    ADMIN_USERS_ROLE: 'admin.users.role',
    ADMIN_ROUTINES_TOGGLE: 'admin.routines.toggle',
    ADMIN_PRICING_UPDATE: 'admin.pricing.update',
});

/**
 * Retorna os itens de navegação principal com visibilidade condicional por papel (RBAC).
 * O item "Painel Admin" só é incluído quando `user?.is_admin === true`.
 *
 * @param {{ is_admin?: boolean } | null | undefined} user
 * @returns {Array<{ key: string, label: string, shortLabel: string, path: string, routeName: string, pattern: string, icon: string, adminOnly?: boolean }>}
 */
export function getNavigationItems(user) {
    const items = [
        {
            key: 'inicio',
            label: 'Início',
            shortLabel: 'Início',
            path: APP_ROUTES.ROUTINES_INDEX,
            routeName: ROUTE_NAMES.ROUTINES_INDEX,
            pattern: 'routines.*',
            icon: 'home',
        },
        {
            key: 'mapa',
            label: 'Buscar Caronas',
            shortLabel: 'Buscar',
            path: APP_ROUTES.MATCHES_INDEX,
            routeName: ROUTE_NAMES.MATCHES_INDEX,
            pattern: 'matches.*',
            icon: 'map',
        },
        {
            key: 'notificacoes',
            label: 'Minhas Caronas',
            shortLabel: 'Caronas',
            path: APP_ROUTES.RIDES_INDEX,
            routeName: ROUTE_NAMES.RIDES_INDEX,
            pattern: 'rides.*',
            icon: 'bell',
        },
        {
            key: 'perfil',
            label: 'Perfil',
            shortLabel: 'Perfil',
            path: APP_ROUTES.PROFILE_EDIT,
            routeName: ROUTE_NAMES.PROFILE_EDIT,
            pattern: 'profile.*',
            icon: 'user',
        },
    ];

    if (user?.is_admin === true) {
        items.push({
            key: 'admin',
            label: 'Painel Admin',
            shortLabel: 'Admin',
            path: APP_ROUTES.ADMIN_DASHBOARD,
            routeName: ROUTE_NAMES.ADMIN_DASHBOARD,
            pattern: 'admin.*',
            icon: 'shield',
            adminOnly: true,
        });
    }

    return items;
}

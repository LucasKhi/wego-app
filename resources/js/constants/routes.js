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
    ROUTINES_CREATE: '/oferecer-carona',
    ROUTINES_STORE: '/minhas-rotinas',
    ROUTINES_UPDATE: '/minhas-rotinas/{routine}',
    ROUTINES_TOGGLE: '/minhas-rotinas/{routine}/alternar',
    ROUTINES_DESTROY: '/minhas-rotinas/{routine}',

    // Busca e Compatibilidade de Caronas
    MATCHES_INDEX: '/buscar-caronas',
    MATCHES_SHOW: '/buscar-caronas/{routine}',

    // Solicitações de Carona
    RIDE_REQUESTS_STORE: '/solicitacoes-carona',
    RIDE_REQUESTS_RESPOND: '/solicitacoes-carona/{rideRequest}/responder',

    // Agenda e Viagens
    RIDES_INDEX: '/minhas-caronas',
    RIDE_TRIPS_CONFIRM: '/viagens/{rideTrip}/confirmar',
    RIDE_TRIPS_CANCEL: '/viagens/{rideTrip}/cancelar',
    RIDE_TRIPS_COMPLETE: '/viagens/{rideTrip}/concluir',

    // Avaliações e Ocorrências
    REVIEWS_STORE: '/avaliacoes',
    INCIDENTS_STORE: '/ocorrencias',

    // Perfil
    PROFILE_EDIT: '/perfil',
    PROFILE_UPDATE: '/perfil',
    PROFILE_DESTROY: '/perfil',

    // Administração (RBAC: ADMIN)
    ADMIN_DASHBOARD: '/painel-admin',
    ADMIN_USERS_ROLE: '/painel-admin/usuarios/{user}/papel',
    ADMIN_ROUTINES_TOGGLE: '/painel-admin/caronas/{routine}/alternar',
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
    ROUTINES_CREATE: 'routines.create',
    ROUTINES_STORE: 'routines.store',
    ROUTINES_UPDATE: 'routines.update',
    ROUTINES_TOGGLE: 'routines.toggle',
    ROUTINES_DESTROY: 'routines.destroy',

    MATCHES_INDEX: 'matches.index',
    MATCHES_SHOW: 'matches.show',

    RIDE_REQUESTS_STORE: 'ride-requests.store',
    RIDE_REQUESTS_RESPOND: 'ride-requests.respond',

    RIDES_INDEX: 'rides.index',
    RIDE_TRIPS_CONFIRM: 'ride-trips.confirm',
    RIDE_TRIPS_CANCEL: 'ride-trips.cancel',
    RIDE_TRIPS_COMPLETE: 'ride-trips.complete',

    REVIEWS_STORE: 'reviews.store',
    INCIDENTS_STORE: 'incidents.store',

    PROFILE_EDIT: 'profile.edit',
    PROFILE_UPDATE: 'profile.update',
    PROFILE_DESTROY: 'profile.destroy',

    ADMIN_DASHBOARD: 'admin.dashboard',
    ADMIN_USERS_ROLE: 'admin.users.role',
    ADMIN_ROUTINES_TOGGLE: 'admin.routines.toggle',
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

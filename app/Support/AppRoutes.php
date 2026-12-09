<?php

namespace App\Support;

/**
 * Fonte única da verdade para todos os caminhos URI (PT-BR) e nomes de rota do WeGo.
 *
 * Mantém os nomes de rota estáveis (compatíveis com Ziggy e `route(...)`) enquanto
 * centraliza todos os segmentos de URL em português.
 */
final class AppRoutes
{
    // Caminhos URI (PT-BR)
    public const WELCOME = '/';

    public const DESIGN_SYSTEM = '/sistema-de-design';

    // Autenticação e Verificação
    public const LOGIN = '/entrar';

    public const REGISTER = '/cadastro';

    public const PASSWORD_REQUEST = '/esqueci-minha-senha';

    public const PASSWORD_EMAIL = '/esqueci-minha-senha';

    public const PASSWORD_RESET = '/redefinir-senha/{token}';

    public const PASSWORD_STORE = '/redefinir-senha';

    public const VERIFICATION_NOTICE = '/verificar-email';

    public const VERIFICATION_CODE_VERIFY = '/verificar-email/codigo';

    public const VERIFICATION_VERIFY = '/verificar-email/{id}/{hash}';

    public const VERIFICATION_SEND = '/verificar-email/reenviar';

    public const PASSWORD_CONFIRM = '/confirmar-senha';

    public const PASSWORD_UPDATE = '/alterar-senha';

    public const LOGOUT = '/sair';

    // Painel e Rotinas
    public const DASHBOARD = '/painel';

    public const ROUTINES_INDEX = '/minhas-rotinas';

    public const ROUTINES_STORE = '/minhas-rotinas';

    public const ROUTINES_UPDATE = '/minhas-rotinas/{routine}';

    public const ROUTINES_TOGGLE = '/minhas-rotinas/{routine}/alternar';

    public const ROUTINES_DESTROY = '/minhas-rotinas/{routine}';

    // Busca e Compatibilidade de Caronas
    public const MATCHES_INDEX = '/buscar-caronas';

    public const MATCHES_PREVIEW = '/buscar-caronas/previa';

    public const MATCHES_SHOW = '/buscar-caronas/{routine}';

    // Solicitações de Carona
    public const RIDE_REQUESTS_STORE = '/solicitacoes-carona';

    public const RIDE_REQUESTS_IMMEDIATE = '/solicitacoes-carona/imediata';

    public const RIDE_REQUESTS_SHOW = '/solicitacoes-carona/{rideRequest}';

    public const RIDE_REQUESTS_RESPOND = '/solicitacoes-carona/{rideRequest}/responder';

    // Agenda e Viagens
    public const RIDES_INDEX = '/minhas-caronas';

    public const RIDE_TRIPS_SHOW = '/viagens/{rideTrip}';

    public const RIDE_TRIPS_CONFIRM = '/viagens/{rideTrip}/confirmar';

    public const RIDE_TRIPS_ARRIVE = '/viagens/{rideTrip}/chegou';

    public const RIDE_TRIPS_BOARD = '/viagens/{rideTrip}/embarcar';

    public const RIDE_TRIPS_CANCEL = '/viagens/{rideTrip}/cancelar';

    public const RIDE_TRIPS_COMPLETE = '/viagens/{rideTrip}/concluir';

    // Avaliações e Ocorrências de Segurança
    public const REVIEWS_STORE = '/avaliacoes';

    public const INCIDENTS_STORE = '/ocorrencias';

    // Perfil do Usuário
    public const PROFILE_EDIT = '/perfil';

    public const PROFILE_UPDATE = '/perfil';

    public const PROFILE_DESTROY = '/perfil';

    public const PROFILE_SETTINGS = '/perfil/configuracoes';

    public const PROFILE_PREFERENCES_UPDATE = '/perfil/preferencias';

    public const PROFILE_ROUTINES = '/perfil/rotinas';

    public const PROFILE_HISTORY = '/perfil/historico';

    public const PROFILE_HELP = '/perfil/ajuda';

    // Administração (RBAC: ADMIN)
    public const ADMIN_DASHBOARD = '/painel-admin';

    public const ADMIN_USERS_ROLE = '/painel-admin/usuarios/{user}/papel';

    public const ADMIN_ROUTINES_TOGGLE = '/painel-admin/caronas/{routine}/alternar';

    public const ADMIN_PRICING_UPDATE = '/painel-admin/precificacao';

    // Nomes de rota (route names)
    public const NAME_WELCOME = 'welcome';

    public const NAME_DESIGN_SYSTEM = 'design-system';

    public const NAME_LOGIN = 'login';

    public const NAME_REGISTER = 'register';

    public const NAME_PASSWORD_REQUEST = 'password.request';

    public const NAME_PASSWORD_EMAIL = 'password.email';

    public const NAME_PASSWORD_RESET = 'password.reset';

    public const NAME_PASSWORD_STORE = 'password.store';

    public const NAME_VERIFICATION_NOTICE = 'verification.notice';

    public const NAME_VERIFICATION_CODE_VERIFY = 'verification.code.verify';

    public const NAME_VERIFICATION_VERIFY = 'verification.verify';

    public const NAME_VERIFICATION_SEND = 'verification.send';

    public const NAME_PASSWORD_CONFIRM = 'password.confirm';

    public const NAME_PASSWORD_UPDATE = 'password.update';

    public const NAME_LOGOUT = 'logout';

    public const NAME_DASHBOARD = 'dashboard';

    public const NAME_ROUTINES_INDEX = 'routines.index';

    public const NAME_ROUTINES_STORE = 'routines.store';

    public const NAME_ROUTINES_UPDATE = 'routines.update';

    public const NAME_ROUTINES_TOGGLE = 'routines.toggle';

    public const NAME_ROUTINES_DESTROY = 'routines.destroy';

    public const NAME_MATCHES_INDEX = 'matches.index';

    public const NAME_MATCHES_PREVIEW = 'matches.preview';

    public const NAME_MATCHES_SHOW = 'matches.show';

    public const NAME_RIDE_REQUESTS_STORE = 'ride-requests.store';

    public const NAME_RIDE_REQUESTS_IMMEDIATE = 'ride-requests.immediate';

    public const NAME_RIDE_REQUESTS_SHOW = 'ride-requests.show';

    public const NAME_RIDE_REQUESTS_RESPOND = 'ride-requests.respond';

    public const NAME_RIDES_INDEX = 'rides.index';

    public const NAME_RIDE_TRIPS_SHOW = 'ride-trips.show';

    public const NAME_RIDE_TRIPS_CONFIRM = 'ride-trips.confirm';

    public const NAME_RIDE_TRIPS_ARRIVE = 'ride-trips.arrive';

    public const NAME_RIDE_TRIPS_BOARD = 'ride-trips.board';

    public const NAME_RIDE_TRIPS_CANCEL = 'ride-trips.cancel';

    public const NAME_RIDE_TRIPS_COMPLETE = 'ride-trips.complete';

    public const NAME_REVIEWS_STORE = 'reviews.store';

    public const NAME_INCIDENTS_STORE = 'incidents.store';

    public const NAME_PROFILE_EDIT = 'profile.edit';

    public const NAME_PROFILE_UPDATE = 'profile.update';

    public const NAME_PROFILE_DESTROY = 'profile.destroy';

    public const NAME_PROFILE_SETTINGS = 'profile.settings';

    public const NAME_PROFILE_PREFERENCES_UPDATE = 'profile.preferences.update';

    public const NAME_PROFILE_ROUTINES = 'profile.routines';

    public const NAME_PROFILE_HISTORY = 'profile.history';

    public const NAME_PROFILE_HELP = 'profile.help';

    public const NAME_ADMIN_DASHBOARD = 'admin.dashboard';

    public const NAME_ADMIN_USERS_ROLE = 'admin.users.role';

    public const NAME_ADMIN_ROUTINES_TOGGLE = 'admin.routines.toggle';

    public const NAME_ADMIN_PRICING_UPDATE = 'admin.pricing.update';

    /**
     * Retorna o mapa completo de nomes de rota para seus respectivos caminhos URI em PT-BR.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            self::NAME_WELCOME => self::WELCOME,
            self::NAME_DESIGN_SYSTEM => self::DESIGN_SYSTEM,
            self::NAME_LOGIN => self::LOGIN,
            self::NAME_REGISTER => self::REGISTER,
            self::NAME_PASSWORD_REQUEST => self::PASSWORD_REQUEST,
            self::NAME_PASSWORD_EMAIL => self::PASSWORD_EMAIL,
            self::NAME_PASSWORD_RESET => self::PASSWORD_RESET,
            self::NAME_PASSWORD_STORE => self::PASSWORD_STORE,
            self::NAME_VERIFICATION_NOTICE => self::VERIFICATION_NOTICE,
            self::NAME_VERIFICATION_CODE_VERIFY => self::VERIFICATION_CODE_VERIFY,
            self::NAME_VERIFICATION_VERIFY => self::VERIFICATION_VERIFY,
            self::NAME_VERIFICATION_SEND => self::VERIFICATION_SEND,
            self::NAME_PASSWORD_CONFIRM => self::PASSWORD_CONFIRM,
            self::NAME_PASSWORD_UPDATE => self::PASSWORD_UPDATE,
            self::NAME_LOGOUT => self::LOGOUT,
            self::NAME_DASHBOARD => self::DASHBOARD,
            self::NAME_ROUTINES_INDEX => self::ROUTINES_INDEX,
            self::NAME_ROUTINES_STORE => self::ROUTINES_STORE,
            self::NAME_ROUTINES_UPDATE => self::ROUTINES_UPDATE,
            self::NAME_ROUTINES_TOGGLE => self::ROUTINES_TOGGLE,
            self::NAME_ROUTINES_DESTROY => self::ROUTINES_DESTROY,
            self::NAME_MATCHES_INDEX => self::MATCHES_INDEX,
            self::NAME_MATCHES_PREVIEW => self::MATCHES_PREVIEW,
            self::NAME_MATCHES_SHOW => self::MATCHES_SHOW,
            self::NAME_RIDE_REQUESTS_STORE => self::RIDE_REQUESTS_STORE,
            self::NAME_RIDE_REQUESTS_IMMEDIATE => self::RIDE_REQUESTS_IMMEDIATE,
            self::NAME_RIDE_REQUESTS_SHOW => self::RIDE_REQUESTS_SHOW,
            self::NAME_RIDE_REQUESTS_RESPOND => self::RIDE_REQUESTS_RESPOND,
            self::NAME_RIDES_INDEX => self::RIDES_INDEX,
            self::NAME_RIDE_TRIPS_SHOW => self::RIDE_TRIPS_SHOW,
            self::NAME_RIDE_TRIPS_CONFIRM => self::RIDE_TRIPS_CONFIRM,
            self::NAME_RIDE_TRIPS_ARRIVE => self::RIDE_TRIPS_ARRIVE,
            self::NAME_RIDE_TRIPS_BOARD => self::RIDE_TRIPS_BOARD,
            self::NAME_RIDE_TRIPS_CANCEL => self::RIDE_TRIPS_CANCEL,
            self::NAME_RIDE_TRIPS_COMPLETE => self::RIDE_TRIPS_COMPLETE,
            self::NAME_REVIEWS_STORE => self::REVIEWS_STORE,
            self::NAME_INCIDENTS_STORE => self::INCIDENTS_STORE,
            self::NAME_PROFILE_EDIT => self::PROFILE_EDIT,
            self::NAME_PROFILE_UPDATE => self::PROFILE_UPDATE,
            self::NAME_PROFILE_DESTROY => self::PROFILE_DESTROY,
            self::NAME_PROFILE_SETTINGS => self::PROFILE_SETTINGS,
            self::NAME_PROFILE_PREFERENCES_UPDATE => self::PROFILE_PREFERENCES_UPDATE,
            self::NAME_PROFILE_ROUTINES => self::PROFILE_ROUTINES,
            self::NAME_PROFILE_HISTORY => self::PROFILE_HISTORY,
            self::NAME_PROFILE_HELP => self::PROFILE_HELP,
            self::NAME_ADMIN_DASHBOARD => self::ADMIN_DASHBOARD,
            self::NAME_ADMIN_USERS_ROLE => self::ADMIN_USERS_ROLE,
            self::NAME_ADMIN_ROUTINES_TOGGLE => self::ADMIN_ROUTINES_TOGGLE,
            self::NAME_ADMIN_PRICING_UPDATE => self::ADMIN_PRICING_UPDATE,
        ];
    }
}

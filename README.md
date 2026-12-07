# WeGo — Mobilidade Colaborativa

Plataforma de carona solidária recorrente baseada em compatibilidade de rotas, dias da semana e horários, com foco inicial em trajetos recorrentes (casa–trabalho e casa–instituição de ensino) e divisão transparente de despesas.

## Stack do MVP
- **Backend:** PHP 8.3+ / Laravel 11+ (MVC + FormRequests + Policies + Services/Actions)
- **Frontend:** Inertia.js + Vue 3 (Composition API) + Tailwind CSS (Mobile-First)
- **Banco de Dados:** MySQL 8+ (com banco de teste isolado)
- **Multiplataforma:** Web responsiva, PWA (`vite-plugin-pwa`) e empacotamento nativo via **Capacitor** (Android / iOS)
- **Mapas:** Integração desacoplada com OpenStreetMap / Leaflet ou MapLibre

## Princípios do MVP
- **Carona solidária e rateio:** foco no compartilhamento de trajetos recorrentes e estimativa transparente de rateio de custos, sem gateway de pagamento embutido no MVP.
- **Privacidade por padrão (LGPD):** exibição de pontos de encontro/regiões aproximadas antes da confirmação da carona.
- **Qualidade de engenharia:** validações e cálculos críticos no servidor, proteção contra race conditions no MySQL, idempotência em operações sensíveis e testes de integração.

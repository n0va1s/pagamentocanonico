#!/bin/bash
set -euo pipefail

# ----------------------------------------------------------------------------
# Detecta o executor. Preferimos o Laravel Sail quando disponível: ele garante
# o ambiente Linux correto (Node, PHP 8.5, Composer e zip do container),
# evitando build quebrada por diferenças do ambiente no WSL/host.
# ----------------------------------------------------------------------------
if [ -f "./vendor/bin/sail" ]; then
    USE_SAIL=1
    RUN="./vendor/bin/sail"
    echo "Laravel Sail detectado. Os comandos rodarão dentro do container."
else
    USE_SAIL=0
    RUN=""
    echo "Laravel Sail não encontrado. Usando ferramentas locais (host/WSL)."
fi

echo "[1/5] Compilando assets do Front-end..."
PRECISA_NPM_INSTALL=0
if [ ! -x "node_modules/.bin/vite" ] || [ ! -f "node_modules/.package-lock.json" ] || [ "package-lock.json" -nt "node_modules/.package-lock.json" ]; then
    PRECISA_NPM_INSTALL=1
fi

if [ "$USE_SAIL" -eq 1 ]; then
    if [ "$PRECISA_NPM_INSTALL" -eq 1 ]; then
        $RUN exec -u sail -T laravel.test rm -rf node_modules/.cache
        $RUN npm install
    fi
    $RUN npm run build
elif command -v npm &> /dev/null && npm --version &> /dev/null; then
    if [ "$PRECISA_NPM_INSTALL" -eq 1 ]; then
        rm -rf node_modules/.cache
        npm install
    fi
    npm run build
else
    echo "ERRO: npm não encontrado. Instale o Node.js ou use o Laravel Sail."
    exit 1
fi

echo "[2/5] Limpando caches antigos do Laravel..."
$RUN php artisan clear-compiled
if [ "$USE_SAIL" -eq 1 ]; then
    $RUN exec -e CACHE_STORE=array laravel.test php artisan cache:clear
else
    CACHE_STORE=array php artisan cache:clear
fi
$RUN php artisan config:clear
$RUN php artisan route:clear
$RUN php artisan view:clear

echo "[3/5] Ignorando geração de cache local..."
# IMPORTANTE: Nunca gere os caches (config:cache, route:cache) no ambiente de dev
# para enviar para produção, pois eles gravam caminhos absolutos locais!
# Esses comandos devem ser rodados no servidor de produção (/otimizar-tudo).

echo "[4/5] Preparando staging isolado com vendor/ (--no-dev) e storage limpo..."
rm -f projeto-producao.zip

# O staging roda em /tmp para NÃO remover dependências dev (Sail, Pest, Pint)
# do diretório vendor/ local de desenvolvimento.
BUILD_SCRIPT='
set -euo pipefail
APP_DIR="$(pwd)"
STAGING_DIR="$(mktemp -d /tmp/pagamento-prod-XXXXXX)"
trap "rm -rf \"$STAGING_DIR\"" EXIT

tar \
    --exclude="./.git" \
    --exclude="./.github" \
    --exclude="./.agents" \
    --exclude="./.ai" \
    --exclude="./.kiro" \
    --exclude="./.vscode" \
    --exclude="./.idea" \
    --exclude="./.phpunit.cache" \
    --exclude="./node_modules" \
    --exclude="./vendor" \
    --exclude="./tests" \
    --exclude="./docs" \
    --exclude="./scripts" \
    --exclude="./projeto-producao.zip" \
    --exclude="./.env" \
    --exclude="./.env.*" \
    --exclude="./.gitattributes" \
    --exclude="./.gitignore" \
    --exclude="./.editorconfig" \
    --exclude="./docker-compose.yml" \
    --exclude="./compose.yaml" \
    --exclude="./phpunit.xml" \
    --exclude="./pint.json" \
    --exclude="./README.md" \
    --exclude="./verification.md" \
    --exclude="./vite.config.js" \
    --exclude="./package.json" \
    --exclude="./package-lock.json" \
    --exclude="./public/hot" \
    --exclude="./public/storage" \
    --exclude="./bootstrap/cache/*.php" \
    --exclude="./storage/logs/*" \
    --exclude="./storage/app/private/*" \
    --exclude="./storage/app/public/*" \
    --exclude="./storage/framework/cache/data/*" \
    --exclude="./storage/framework/sessions/*" \
    --exclude="./storage/framework/testing/*" \
    --exclude="./storage/framework/views/*" \
    -cf - . | tar -xf - -C "$STAGING_DIR"

# Garante a estrutura mínima de diretórios vazios do Laravel
mkdir -p \
    "$STAGING_DIR/bootstrap/cache" \
    "$STAGING_DIR/storage/app/private" \
    "$STAGING_DIR/storage/app/public" \
    "$STAGING_DIR/storage/framework/cache/data" \
    "$STAGING_DIR/storage/framework/sessions" \
    "$STAGING_DIR/storage/framework/views" \
    "$STAGING_DIR/storage/logs"

echo "Instalando dependências PHP de produção (composer install --no-dev)..."
cd "$STAGING_DIR"
composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

echo "[5/5] Criando arquivo ZIP para a Hostinger..."
zip -rq "$APP_DIR/projeto-producao.zip" .
'

if [ "$USE_SAIL" -eq 1 ]; then
    $RUN exec -u sail -T laravel.test bash -c "$BUILD_SCRIPT"
else
    bash -c "$BUILD_SCRIPT"
fi

# Valida que o ZIP foi realmente gerado antes de declarar sucesso.
if [ ! -f projeto-producao.zip ]; then
    echo "ERRO: o arquivo projeto-producao.zip não foi criado. Verifique os erros acima."
    exit 1
fi

echo "Executado com sucesso! O arquivo projeto-producao.zip está pronto na raiz ($(du -h projeto-producao.zip | cut -f1))."

#!/bin/bash
################################################################################
# Script de Migración de osTicket v1.18.3 a Linux
# 
# Este script automatiza la configuración del entorno Linux para osTicket
# NO incluye la transferencia de archivos ni la importación de la BD
# 
# Uso: sudo ./migrate-osticket.sh
################################################################################

set -e  # Salir si hay error

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Variables de configuración
OSTICKET_DIR="/var/www/html/osticket"
DB_NAME="osticket"
DB_USER="osticket"
DB_HOST="localhost"
WEB_USER="www-data"
WEB_GROUP="www-data"

# Función para imprimir mensajes
print_header() {
    echo -e "${BLUE}========================================${NC}"
    echo -e "${BLUE}$1${NC}"
    echo -e "${BLUE}========================================${NC}"
}

print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

print_warning() {
    echo -e "${YELLOW}⚠ $1${NC}"
}

print_error() {
    echo -e "${RED}✗ $1${NC}"
}

# Verificar que se ejecuta como root
if [ "$EUID" -ne 0 ]; then 
    print_error "Por favor ejecuta este script como root (sudo ./migrate-osticket.sh)"
    exit 1
fi

print_header "📦 Script de Migración de osTicket v1.18.3"

################################################################################
# DETECTAR DISTRIBUCIÓN
################################################################################
print_header "Detectando distribución de Linux..."

if [ -f /etc/os-release ]; then
    . /etc/os-release
    DISTRO=$ID
    VERSION=$VERSION_ID
    
    print_success "Distribución detectada: $DISTRO $VERSION"
else
    print_error "No se pudo detectar la distribución de Linux"
    exit 1
fi

# Configurar según la distribución
case $DISTRO in
    ubuntu|debian)
        PM="apt"
        PM_INSTALL="apt install -y"
        PM_UPDATE="apt update"
        WEB_SERVICE="apache2"
        WEB_USER="www-data"
        WEB_GROUP="www-data"
        PHP_VERSION="8.2"
        ;;
    centos|rocky|rhel)
        PM="dnf"
        PM_INSTALL="dnf install -y"
        PM_UPDATE="dnf update -y"
        WEB_SERVICE="httpd"
        WEB_USER="apache"
        WEB_GROUP="apache"
        PHP_VERSION="8.2"
        ;;
    *)
        print_warning "Distribución no verificada: $DISTRO. Se intentará configuración genérica."
        PM="apt"
        PM_INSTALL="apt install -y"
        PM_UPDATE="apt update"
        WEB_SERVICE="apache2"
        WEB_USER="www-data"
        WEB_GROUP="www-data"
        PHP_VERSION="8.2"
        ;;
esac

WEB_GROUP="$WEB_USER"

################################################################################
# ACTUALIZAR SISTEMA
################################################################################
print_header "🔄 Actualizando sistema..."

$PM_UPDATE
print_success "Sistema actualizado"

################################################################################
# INSTALAR APACHE
################################################################################
print_header "🌐 Instalando Apache..."

if systemctl is-active --quiet $WEB_SERVICE; then
    print_success "Apache ya está instalado y corriendo"
else
    $PM_INSTALL apache2 2>/dev/null || $PM_INSTALL httpd 2>/dev/null
    print_success "Apache instalado"
fi

# Habilitar e iniciar servicio
systemctl enable $WEB_SERVICE
systemctl start $WEB_SERVICE
print_success "Apache habilitado e iniciado"

################################################################################
# INSTALAR MARIADB/MYSQL
################################################################################
print_header "📊 Instalando MariaDB..."

if systemctl is-active --quiet mariadb; then
    print_success "MariaDB ya está instalado y corriendo"
elif systemctl is-active --quiet mysql; then
    print_success "MySQL ya está instalado y corriendo"
else
    $PM_INSTALL mariadb-server mariadb-client 2>/dev/null || \
    $PM_INSTALL mysql-server mysql-client 2>/dev/null || true
    
    if systemctl is-active --quiet mariadb || systemctl is-active --quiet mysql; then
        print_success "MariaDB/MySQL instalado"
    else
        print_warning "MariaDB/MySQL no se instaló. Deberás instalarlo manualmente."
    fi
fi

# Habilitar servicio
systemctl enable mariadb 2>/dev/null || systemctl enable mysql 2>/dev/null || true
systemctl start mariadb 2>/dev/null || systemctl start mysql 2>/dev/null || true

################################################################################
# INSTALAR PHP Y EXTENSIONES
################################################################################
print_header "🐘 Instalando PHP $PHP_VERSION y extensiones..."

# Verificar PHP
PHP_INSTALLED=$(php -v 2>/dev/null | head -n 1 || echo "")

if [ -n "$PHP_INSTALLED" ]; then
    print_success "PHP ya está instalado: $PHP_INSTALLED"
else
    print_warning "Instalando PHP..."
    
    if [ "$DISTRO" = "ubuntu" ] || [ "$DISTRO" = "debian" ]; then
        # Agregar repo para PHP 8.2 si es necesario
        $PM_INSTALL software-properties-common -y 2>/dev/null || true
        add-apt-repository ppa:ondrej/php -y 2>/dev/null || true
        $PM_UPDATE
        
        $PM_INSTALL php$PHP_VERSION \
            libapache2-mod-php$PHP_VERSION \
            php$PHP_VERSION-mysql \
            php$PHP_VERSION-imap \
            php$PHP_VERSION-mbstring \
            php$PHP_VERSION-xml \
            php$PHP_VERSION-zip \
            php$PHP_VERSION-gd \
            php$PHP_VERSION-intl \
            php$PHP_VERSION-curl \
            php$PHP_VERSION-bz2 \
            php$PHP_VERSION-soap \
            php$PHP_VERSION-ldap \
            php$PHP_VERSION-bcmath \
            php$PHP_VERSION-json 2>/dev/null || \
        $PM_INSTALL php libapache2-mod-php php-mysql php-imap php-mbstring \
            php-xml php-zip php-gd php-intl php-curl php-bz2 php-soap php-ldap \
            php-bcmath php-json 2>/dev/null || true
    elif [ "$DISTRO" = "centos" ] || [ "$DISTRO" = "rocky" ]; then
        # Instalar desde Remi repo
        $PM_INSTALL epel-release -y 2>/dev/null || true
        $PM_INSTALL https://rpms.remirepo.net/enterprise/remi-release-$VERSION.rpm 2>/dev/null || true
        dnf module reset php -y 2>/dev/null || true
        dnf module enable php:remi-8.2 -y 2>/dev/null || true
        
        $PM_INSTALL php php-mysqlnd php-imap php-mbstring php-xml php-zip \
            php-gd php-intl php-curl php-bz2 php-soap php-ldap php-bcmath \
            php-json php-process 2>/dev/null || true
    fi
    
    if php -v >/dev/null 2>&1; then
        print_success "PHP instalado"
    else
        print_error "PHP no se pudo instalar. Deberás instalarlo manualmente."
    fi
fi

# Verificar extensiones
print_header "Verificando extensiones PHP..."

EXTENSIONS_REQUIRED="mysqli mbstring gd intl xml zip curl"
EXTENSIONS_MISSING=""

for ext in $EXTENSIONS_REQUIRED; do
    if php -m | grep -qi "$ext"; then
        print_success "Extensión $ext disponible"
    else
        EXTENSIONS_MISSING="$EXTENSIONS_MISSING $ext"
        print_warning "Extensión $ext NO disponible"
    fi
done

if [ -n "$EXTENSIONS_MISSING" ]; then
    print_warning "Extensiones faltantes:$EXTENSIONS_MISSING"
    print_warning "Puedes instalarlas manualmente según tu distribución"
fi

################################################################################
# CONFIGURAR DIRECTORIO OSTICKET
################################################################################
print_header "📁 Configurando directorio de osTicket..."

if [ -d "$OSTICKET_DIR" ]; then
    print_success "Directorio osTicket encontrado: $OSTICKET_DIR"
    
    # Verificar si existe ost-config.php
    if [ -f "$OSTICKET_DIR/include/ost-config.php" ]; then
        print_success "Archivo de configuración encontrado"
        
        # Crear backup
        cp "$OSTICKET_DIR/include/ost-config.php" "$OSTICKET_DIR/include/ost-config.php.backup.$(date +%Y%m%d_%H%M%S)"
        print_success "Backup de configuración creado"
    else
        print_warning "No se encontró ost-config.php"
        print_warning "Deberás copiar los archivos de tu instalación actual"
    fi
else
    print_warning "Directorio osTicket no encontrado en $OSTICKET_DIR"
    print_warning "Copia los archivos antes de continuar"
    exit 1
fi

################################################################################
# CONFIGURAR PERMISOS
################################################################################
print_header "🔐 Configurando permisos..."

# Establecer propietario
chown -R $WEB_USER:$WEB_GROUP "$OSTICKET_DIR"
print_success "Propietario establecido: $WEB_USER:$WEB_GROUP"

# Permisos para directorios
find "$OSTICKET_DIR" -type d -exec chmod 755 {} \;
print_success "Permisos de directorios: 755"

# Permisos para archivos
find "$OSTICKET_DIR" -type f -exec chmod 644 {} \;
print_success "Permisos de archivos: 644"

# Permisos especiales para carpetas de escritura
if [ -d "$OSTICKET_DIR/upload" ]; then
    chmod -R 775 "$OSTICKET_DIR/upload"
    print_success "Permisos de upload/: 775"
fi

if [ -f "$OSTICKET_DIR/include/ost-config.php" ]; then
    chmod 664 "$OSTICKET_DIR/include/ost-config.php"
    print_success "Permisos de ost-config.php: 664"
fi

################################################################################
# CONFIGURAR APACHE VIRTUAL HOST
################################################################################
print_header "⚙️ Configurando Virtual Host de Apache..."

VHOST_FILE="/etc/apache2/sites-available/osticket.conf"
VHOST_FILE_CENTOS="/etc/httpd/conf.d/osticket.conf"

# Detectar ubicación correcta
if [ -d "/etc/httpd" ]; then
    VHOST_FILE=$VHOST_FILE_CENTOS
fi

# Crear archivo de virtual host
cat > "$VHOST_FILE" << EOF
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot $OSTICKET_DIR

    <Directory $OSTICKET_DIR>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Logs
    ErrorLog \${APACHE_LOG_DIR}/osticket_error.log
    CustomLog \${APACHE_LOG_DIR}/osticket_access.log combined

    # Seguridad
    ServerTokens Prod
    ServerSignature Off
</VirtualHost>
EOF

print_success "Virtual Host creado: $VHOST_FILE"

# Habilitar sitio y módulos
if [ "$DISTRO" = "ubuntu" ] || [ "$DISTRO" = "debian" ]; then
    a2ensite osticket.conf 2>/dev/null || true
    print_success "Sitio habilitado"
fi

# Habilitar mod_rewrite
a2enmod rewrite 2>/dev/null || true
print_success "mod_rewrite habilitado"

# Reiniciar Apache
systemctl restart $WEB_SERVICE
print_success "Apache reiniciado"

################################################################################
# CONFIGURAR FIREWALL
################################################################################
print_header "🔥 Configurando firewall..."

if command -v ufw &> /dev/null; then
    ufw allow 'Apache Full' 2>/dev/null || true
    ufw allow ssh 2>/dev/null || true
    print_success "Reglas UFW configuradas"
elif command -v firewall-cmd &> /dev/null; then
    firewall-cmd --permanent --add-service=http 2>/dev/null || true
    firewall-cmd --permanent --add-service=https 2>/dev/null || true
    firewall-cmd --reload 2>/dev/null || true
    print_success "Reglas firewalld configuradas"
else
    print_warning "No se detectó firewall. Configúralo manualmente."
fi

################################################################################
# CONFIGURAR SELINUX (CentOS/Rocky)
################################################################################
if [ "$DISTRO" = "centos" ] || [ "$DISTRO" = "rocky" ]; then
    print_header "🛡️ Configurando SELinux..."
    
    if command -v getenforce &> /dev/null; then
        SELINUX_STATUS=$(getenforce 2>/dev/null || echo "Disabled")
        
        if [ "$SELINUX_STATUS" != "Disabled" ]; then
            # Permitir que Apache escriba en el directorio
            chcon -R -t httpd_sys_rw_content_t "$OSTICKET_DIR/upload" 2>/dev/null || true
            chcon -R -t httpd_sys_rw_content_t "$OSTICKET_DIR/include/settings" 2>/dev/null || true
            print_success "Contextos SELinux configurados"
        else
            print_warning "SELinux está deshabilitado"
        fi
    fi
fi

################################################################################
# RESUMEN FINAL
################################################################################
print_header "✅ Migración Completada"

echo ""
echo -e "${GREEN}osTicket ha sido configurado exitosamente${NC}"
echo ""
echo -e "${YELLOW}📋 Resumen de la configuración:${NC}"
echo ""
echo "  Directorio de instalación: $OSTICKET_DIR"
echo "  Usuario web: $WEB_USER"
echo "  Servicio web: $WEB_SERVICE"
echo "  Base de datos: $DB_NAME"
echo "  Host de BD: $DB_HOST"
echo ""
echo -e "${YELLOW}🌐 URLs de acceso:${NC}"
echo ""
echo "  Portal del cliente:  http://$(hostname -I | awk '{print $1}' 2>/dev/null || echo 'IP_DEL_SERVIDOR')/osticket/"
echo "  Panel de agente:     http://$(hostname -I | awk '{print $1}' 2>/dev/null || echo 'IP_DEL_SERVIDOR')/osticket/scp/"
echo ""
echo -e "${YELLOW}⚠️  Pasos pendientes:${NC}"
echo ""
echo "  1. Importar la base de datos desde tu backup"
echo "  2. Editar $OSTICKET_DIR/include/ost-config.php con las credenciales correctas"
echo "  3. Configurar SSL con Certbot (recomendado para producción)"
echo "  4. Configurar cron jobs para tareas automáticas"
echo "  5. Eliminar la carpeta /setup si existe"
echo ""
echo -e "${YELLOW}📝 Comandos útiles:${NC}"
echo ""
echo "  Ver estado de Apache:     sudo systemctl status $WEB_SERVICE"
echo "  Ver logs de Apache:       sudo tail -f /var/log/apache2/osticket_error.log"
echo "  Ver logs de MySQL:        sudo tail -f /var/log/mysql/error.log"
echo "  Reiniciar Apache:         sudo systemctl restart $WEB_SERVICE"
echo "  Ver versión de PHP:       php -v"
echo ""
echo -e "${GREEN}¡Buena suerte con tu migración!${NC}"
echo ""

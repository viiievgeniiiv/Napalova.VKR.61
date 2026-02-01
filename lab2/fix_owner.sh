#!/bin/bash

# Скрипт для исправления владельца и прав папки site_lab2
# Запуск: sudo bash fix_owner.sh

echo "═══════════════════════════════════════════════════════════════"
echo "  ИСПРАВЛЕНИЕ ВЛАДЕЛЬЦА И ПРАВ ПАПКИ site_lab2"
echo "═══════════════════════════════════════════════════════════════"
echo ""

# Определяем путь к папке
SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
TARGET_DIR="$SCRIPT_DIR/site_lab2"

echo "Папка для исправления: $TARGET_DIR"
echo ""

# Проверяем существование папки
if [ ! -d "$TARGET_DIR" ]; then
    echo "❌ Папка не существует. Создаём..."
    mkdir -p "$TARGET_DIR"
    if [ $? -eq 0 ]; then
        echo "✅ Папка создана"
    else
        echo "❌ ОШИБКА: Не удалось создать папку"
        exit 1
    fi
else
    echo "✅ Папка существует"
fi

echo ""
echo "───────────────────────────────────────────────────────────────"
echo "ИЗМЕНЕНИЕ ВЛАДЕЛЬЦА"
echo "───────────────────────────────────────────────────────────────"
echo ""

# Определяем пользователя веб-сервера
WEB_USER="www-data"

# Проверяем, существует ли пользователь www-data
if ! id "$WEB_USER" &>/dev/null; then
    # Пробуем apache (для CentOS/RHEL)
    WEB_USER="apache"
    if ! id "$WEB_USER" &>/dev/null; then
        # Пробуем nginx
        WEB_USER="nginx"
        if ! id "$WEB_USER" &>/dev/null; then
            echo "❌ Не удалось определить пользователя веб-сервера"
            echo "   Укажите пользователя вручную:"
            echo "   chown -R YOUR_USER:YOUR_USER $TARGET_DIR"
            exit 1
        fi
    fi
fi

echo "Пользователь веб-сервера: $WEB_USER"
echo "Изменение владельца на $WEB_USER:$WEB_USER..."

chown -R "$WEB_USER:$WEB_USER" "$TARGET_DIR"

if [ $? -eq 0 ]; then
    echo "✅ Владелец успешно изменён"
else
    echo "❌ ОШИБКА: Не удалось изменить владельца"
    echo "   Убедитесь, что скрипт запущен с правами sudo"
    exit 1
fi

echo ""
echo "───────────────────────────────────────────────────────────────"
echo "УСТАНОВКА ПРАВ ДОСТУПА"
echo "───────────────────────────────────────────────────────────────"
echo ""

chmod -R 777 "$TARGET_DIR"

if [ $? -eq 0 ]; then
    echo "✅ Права 777 успешно установлены"
else
    echo "❌ ОШИБКА: Не удалось установить права"
    exit 1
fi

echo ""
echo "───────────────────────────────────────────────────────────────"
echo "ПРОВЕРКА РЕЗУЛЬТАТА"
echo "───────────────────────────────────────────────────────────────"
echo ""

# Показываем текущие права и владельца
ls -la "$TARGET_DIR" | head -1
echo ""
echo "Владелец: $(stat -c '%U:%G' "$TARGET_DIR" 2>/dev/null || stat -f '%Su:%Sg' "$TARGET_DIR" 2>/dev/null)"
echo "Права: $(stat -c '%a' "$TARGET_DIR" 2>/dev/null || stat -f '%A' "$TARGET_DIR" 2>/dev/null)"

echo ""
echo "═══════════════════════════════════════════════════════════════"
echo "  ✅ ГОТОВО! ВЛАДЕЛЕЦ И ПРАВА УСПЕШНО ИЗМЕНЕНЫ"
echo "═══════════════════════════════════════════════════════════════"
echo ""
echo "Теперь попробуйте загрузить файл через upload_files.php"
echo ""

# Отключаем SELinux если он активен
if command -v getenforce &> /dev/null; then
    SELINUX_STATUS=$(getenforce)
    if [ "$SELINUX_STATUS" != "Disabled" ] && [ "$SELINUX_STATUS" != "Permissive" ]; then
        echo "⚠️  ОБНАРУЖЕН АКТИВНЫЙ SELINUX"
        echo ""
        echo "Для корректной работы загрузки файлов выполните:"
        echo "  sudo setenforce 0"
        echo ""
        echo "Или настройте SELinux для веб-сервера:"
        echo "  sudo chcon -R -t httpd_sys_rw_content_t $TARGET_DIR"
        echo ""
    fi
fi


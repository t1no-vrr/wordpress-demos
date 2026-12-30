#!/bin/sh
# Local WordPress on SQLite: tests/local.sh <catalog|kitchen|law> <port> <folder with WordPress and the SQLite plugin>
set -e
site=$1; port=$2; core=$3; here=$(cd "$(dirname "$0")/.." && pwd); dir=${4:-/tmp/wp-$site}
case $site in
  catalog) theme=pidiom; plugins="two-lang site-leads catalog-prices"; lang=uk;;
  kitchen) theme=stilnytsia; plugins="two-lang site-leads kitchen-works"; lang=uk;;
  law) theme=calloway; plugins="two-lang site-leads"; lang=en_US;;
esac
rm -rf "$dir"; cp -r "$core" "$dir"; cd "$dir"
cp wp-content/plugins/sqlite-database-integration/db.copy wp-content/db.php
sed -e "s/database_name_here/x/;s/username_here/x/;s/password_here/x/;s/localhost/x/" wp-config-sample.php > wp-config.php
sed -i "s#/\* That's all#define('WP_ENVIRONMENT_TYPE','local');define('WP_DEBUG_LOG',true);define('WP_DEBUG_DISPLAY',false);define('DISABLE_WP_CRON',true);define('WP_HTTP_BLOCK_EXTERNAL',true);\n/* That's all#;s/define( 'WP_DEBUG', false )/define('WP_DEBUG',true)/" wp-config.php
ln -s "$here/themes/$theme" wp-content/themes/$theme
for p in $plugins; do ln -s "$here/plugins/$p" wp-content/plugins/$p; done
cat > setup.php <<P
<?php
\$_SERVER['HTTP_HOST']='localhost:$port'; \$_SERVER['REQUEST_URI']='/';
define('WP_INSTALLING',true);
require 'wp-load.php'; require 'wp-admin/includes/upgrade.php';
wp_install('demo','admin','admin@example.com',true,'','password');
update_option('siteurl','http://localhost:$port'); update_option('home','http://localhost:$port');
update_option('active_plugins', array_map(fn(\$p)=>"\$p/\$p.php", explode(' ','$plugins')));
update_option('template','$theme'); update_option('stylesheet','$theme'); update_option('WPLANG','$lang');
P
[ $lang = uk ] && mkdir -p wp-content/languages && echo "<?php return array( 'messages' => array() );" > wp-content/languages/uk.l10n.php
php setup.php
mkdir -p wp-content/demo; cp "$here/demo/helpers.php" "$here/demo/$site/seed.php" wp-content/demo/; cp -r "$here/demo/$site/img" wp-content/demo/
cat > seed.php <<P
<?php
\$_SERVER['HTTP_HOST']='localhost:$port'; \$_SERVER['REQUEST_URI']='/';
require 'wp-load.php'; wp_set_current_user(1); require 'wp-content/demo/seed.php'; echo "seeded\n";
P
php seed.php
cat > router.php <<'P'
<?php
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$f = __DIR__ . $p;
if (is_dir($f) && is_file("$f/index.php") && $p !== '/') { $f = rtrim($f,'/') . '/index.php'; $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = rtrim($p,'/') . '/index.php'; chdir(dirname($f)); require $f; return; }
if ($p !== '/' && is_file($f)) return false;
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php'; unset($_SERVER['PATH_INFO']);
require __DIR__ . '/index.php';
P

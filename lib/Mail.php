<?php
require_once dirname(__FILE__).'/dompdf/lib/html5lib/Parser.php';
//require_once dirname(__FILE__).'/dompdf/lib/php-font-lib/src/FontLib/Autoloader.php';
//require_once dirname(__FILE__).'/dompdf/lib/php-svg-lib/src/autoload.php';
require_once dirname(__FILE__).'/dompdf/src/Autoloader.php';
require_once dirname(__FILE__).'/php-svg-lib-master/src/autoload.php';
Dompdf\Autoloader::register();
use Dompdf\Dompdf;
use Dompdf\Options;

if (!defined('DOMPDF_ENABLE_REMOTE')) {
    define('DOMPDF_ENABLE_REMOTE', false);
}
if (!defined('SMARTY_DIR')) {
    define('SMARTY_DIR', dirname(__FILE__).'/smarty-3.1.33/libs/');
}
require_once SMARTY_DIR . 'Smarty.class.php';

error_reporting(E_ALL & ~E_NOTICE);

/**
 * Create and configure a Smarty template engine instance.
 *
 * @param array $keysAndValues Variables to assign to the template
 * @return Smarty
 */
function createSmartyInstance(array $keysAndValues) {
    $baseDir = dirname(__FILE__) . '/..';
    $smarty = new Smarty();
    $smarty->setTemplateDir($baseDir . '/var/template/');
    $smarty->setCompileDir($baseDir . '/var/smarty/templates_c/');
    $smarty->setConfigDir($baseDir . '/var/smarty/configs/');
    $smarty->setCacheDir($baseDir . '/var/smarty/cache/');
    foreach ($keysAndValues as $key => $value) {
        $smarty->assign($key, $value);
    }
    return $smarty;
}

/**
 * Generate PDF File from HTML 
 * @param string $templateFile  template name 
 * @param array $keysAndValues keys and values to replace in the template 
 * @param string $pdfFile filename of PDF generated 
 * @return integer 0 ok 1: error
 **/
function generatePdf(string $templateFile, array $keysAndValues, string $pdfFile) {
    $smarty = createSmartyInstance($keysAndValues);
    $output = $smarty->fetch($templateFile);

    $options = new Options();
    $options->set('defaultFont', 'Courier');
    $options->set('enable_remote', false);
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($output);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $outputPDF = $dompdf->output();
    file_put_contents($pdfFile, $outputPDF);

    return 0;
}

/**
 * Generate MailContent 
 * @param string $templateFile  template name 
 * @param array $keysAndValues keys and values to replace in the template 
 * @return string content from mail 
 **/
function generateAndGetMailContent(string $templateFile, array $keysAndValues) {
    $smarty = createSmartyInstance($keysAndValues);
    return $smarty->fetch($templateFile);
}

/**
 * Validate email address format.
 *
 * @param string $str Email address
 * @return bool
 */
function isValidEmail($str) {
    return filter_var(trim((string) $str), FILTER_VALIDATE_EMAIL) !== false;
}

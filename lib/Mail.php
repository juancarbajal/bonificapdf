<?php
require_once dirname(__FILE__) . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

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

    $baseDir = realpath(dirname(__FILE__) . '/..');
    $options = new Options();
    $options->set('defaultFont', 'Courier');
    $options->set('enable_remote', false);
    if ($baseDir !== false) {
        $options->set('chroot', $baseDir);
    }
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

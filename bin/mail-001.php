<?php
require_once dirname(__FILE__) . '/../lib/Mail.php';
require_once dirname(__FILE__) . '/../lib/PHPMailer/src/Exception.php';
require_once dirname(__FILE__) . '/../lib/PHPMailer/src/PHPMailer.php';
require_once dirname(__FILE__) . '/../lib/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$dryRun = false;
$periodArg = null;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($periodArg === null) {
        $periodArg = $arg;
    }
}

if ($periodArg === null || !preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $periodArg, $matches)) {
    exit("Usage: mail-001.php <period YYYY-mm> [--dry-run]\n");
}

$year = (int) $matches[1];
$month = (int) $matches[2];
$periodSuffix = $matches[1] . $matches[2];

echo '========== Periodo : ' . $periodArg . ($dryRun ? ' [DRY-RUN]' : '') . " ==========\n";

$dtDate = new DateTime($periodArg . '-01');
$options = include dirname(__FILE__) . '/../config.php';

$dsn = sprintf(
    'mysql:dbname=%s;host=%s;charset=utf8',
    $options['database']['name'],
    $options['database']['host']
);
$connection = new PDO($dsn, $options['database']['user'], $options['database']['pass'], array(
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
));

$months = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$monthName = $months[$month - 1];
$firstDate = $dtDate->format('d/m/Y');
$lastDate = $dtDate->format('t/m/Y');

$sql = "SELECT
    concat(lpad(o.redeem_store_id, 4, '0'), :period_suffix) AS docNumber,
    s.id AS supplier_id,
    st.id AS store_id,
    o.redeem_store_name AS companyName,
    st.email,
    o.id AS idPedido,
    o.used_date AS datePedido,
    o.bonus_short_title AS bonificacionPedido,
    o.consultant_document_number AS dniPedido,
    @st := round(o.bonus_special_price / 1.18, 2) AS subtotalPedido,
    round(o.bonus_special_price - @st, 2) AS igvPedido,
    round(o.bonus_special_price, 2) AS totalPedido,
    o.status
FROM orders o
INNER JOIN suppliers s ON o.redeem_supplier_id = s.id
INNER JOIN stores st ON o.redeem_store_id = st.id
WHERE extract(year FROM o.used_date) = :year
  AND extract(month FROM o.used_date) = :month
  AND o.status = 'used'
ORDER BY o.redeem_supplier_id ASC, st.id, o.used_date ASC";

$stmt = $connection->prepare($sql);
$stmt->execute(array(
    ':period_suffix' => $periodSuffix,
    ':year' => $year,
    ':month' => $month,
));
$rows = $stmt->fetchAll();

$groupData = array();
foreach ($rows as $rs) {
    $docNumber = $rs['docNumber'];
    if (!isset($groupData[$docNumber])) {
        $groupData[$docNumber] = array_merge(array(
            'docNumber' => $rs['docNumber'],
            'docYear' => (string) $year,
            'docFrom' => $firstDate,
            'docTo' => $lastDate,
            'companyName' => $rs['companyName'],
            'docCurrency' => 'Soles',
            'docCurrencySym' => 'S/.',
            'monthName' => $monthName,
            'docTotal' => 0.00,
            'docSubtotal' => 0.00,
            'docIgv' => 0.00,
            'email' => $rs['email'],
            'detail' => array(),
        ), $options['appInfo']);
    }

    $groupData[$docNumber]['docTotal'] += (float) $rs['totalPedido'];
    $groupData[$docNumber]['docSubtotal'] += (float) $rs['subtotalPedido'];
    $groupData[$docNumber]['docIgv'] += (float) $rs['igvPedido'];

    $rs['totalPedido'] = number_format((float) $rs['totalPedido'], 2, '.', '');
    $groupData[$docNumber]['detail'][] = $rs;
}

$logDir = dirname(__FILE__) . '/../var/log';
$logFile = $logDir . '/mail-001-' . $periodArg . '.log';

foreach ($groupData as $rs) {
    $rs['docTotal'] = number_format($rs['docTotal'], 2, '.', '');
    $rs['docSubtotal'] = number_format($rs['docSubtotal'], 2, '.', '');
    $rs['docIgv'] = number_format($rs['docIgv'], 2, '.', '');

    $mailContent = generateAndGetMailContent('mail-001.tpl', $rs);
    $pdfFile = dirname(__FILE__) . '/../var/pdf/' . $rs['docNumber'] . '.pdf';
    generatePdf('mail-001.pdf.tpl', $rs, $pdfFile);

    echo 'DocNumber : ' . $rs['docNumber'] . "\n";
    echo 'CompanyName : ' . $rs['companyName'] . "\n";
    echo 'Email : ' . $rs['email'] . "\n";

    if ($dryRun) {
        $msg = '[DRY-RUN] PDF generated at ' . $pdfFile . ', email skipped.';
        echo $msg . "\n";
        file_put_contents($logFile, date('c') . ' [' . $rs['docNumber'] . '] ' . $msg . "\n", FILE_APPEND);
        continue;
    }

    $mail = new PHPMailer();
    $mail->isSMTP();
    $mail->SMTPAuth = true;
    $mail->Host = $options['mail']['host'];
    $mail->Port = $options['mail']['port'];
    $mail->Username = $options['mail']['from'];
    $mail->Password = $options['mail']['password'];
    $mail->SMTPSecure = 'tls';
    $mail->CharSet = $options['mail']['charset'];
    $mail->setFrom($options['mail']['from'], $options['mail']['nameFrom']);

    $recipientCount = 0;
    if (!empty($rs['email'])) {
        $arrEmail = explode(',', $rs['email']);
        foreach ($arrEmail as $email) {
            $trimmed = trim($email);
            if (isValidEmail($trimmed)) {
                $mail->addAddress($trimmed);
                $recipientCount++;
            }
        }
    }

    if (!empty($options['mail']['reply']) && isValidEmail($options['mail']['reply'])) {
        $mail->addReplyTo($options['mail']['reply'], $options['mail']['reply']);
    }
    if (!empty($options['mail']['cc']) && isValidEmail($options['mail']['cc'])) {
        $mail->addCC($options['mail']['cc']);
    }

    $msg = '';
    if ($recipientCount === 0) {
        $msg = 'Skipped: no valid recipient email address.';
    } else {
        $mail->Subject = 'Reporte de redenciones ' . $rs['companyName'];
        $mail->Body = $mailContent;
        $mail->addAttachment($pdfFile);
        if (!$mail->send()) {
            $msg = 'Mailer Error: ' . $mail->ErrorInfo;
        } else {
            $msg = 'Message sent!';
        }
    }

    echo $msg . "\n";
    file_put_contents($logFile, date('c') . ' [' . $rs['docNumber'] . '] ' . $msg . "\n", FILE_APPEND);
}

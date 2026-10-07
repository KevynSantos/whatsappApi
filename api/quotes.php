<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

/*
|--------------------------------------------------------------------------
| LOG DE DIAGNÓSTICO
|--------------------------------------------------------------------------
|
| O arquivo será criado na mesma pasta:
|
| api/debug.log
|
| Ele registra:
| - método HTTP
| - data/hora
| - dados recebidos pelo PHP
| - valor específico de "service"
|
*/

function writeDebugLog(string $message): void
{
    $logFile = __DIR__ . '/debug.log';

    $date = date('Y-m-d H:i:s');

    file_put_contents(
        $logFile,
        "[{$date}] {$message}" . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}


/*
|--------------------------------------------------------------------------
| Verifica método HTTP
|--------------------------------------------------------------------------
*/

writeDebugLog(
    'Nova requisição recebida. Método: ' .
    ($_SERVER['REQUEST_METHOD'] ?? 'DESCONHECIDO')
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    writeDebugLog('ERRO: Método não permitido.');

    respond([
        'error' => 'Método não permitido.'
    ], 405);
}


/*
|--------------------------------------------------------------------------
| Lê JSON recebido
|--------------------------------------------------------------------------
*/

$data = readJsonBody();


/*
|--------------------------------------------------------------------------
| LOG COMPLETO DA REQUISIÇÃO
|--------------------------------------------------------------------------
*/

writeDebugLog(
    'Dados recebidos: ' .
    print_r($data, true)
);


/*
|--------------------------------------------------------------------------
| LOG ESPECÍFICO DO SERVICE
|--------------------------------------------------------------------------
*/

writeDebugLog(
    'SERVICE recebido: [' .
    (string)($data['service'] ?? 'NÃO INFORMADO') .
    ']'
);


/*
|--------------------------------------------------------------------------
| Dados do formulário
|--------------------------------------------------------------------------
*/

$name = requiredString(
    $data,
    'name',
    'o nome'
);

$email = requiredString(
    $data,
    'email',
    'o email'
);

$phone = requiredString(
    $data,
    'phone',
    'o telefone'
);

$service = requiredString(
    $data,
    'service',
    'o serviço'
);

$eventDate = requiredString(
    $data,
    'eventDate',
    'a data do evento'
);

$eventTime = requiredString(
    $data,
    'eventTime',
    'o horário do evento'
);

$address = requiredString(
    $data,
    'address',
    'o endereço'
);

$eventType = trim(
    (string)($data['eventType'] ?? '')
);

$guestCount = trim(
    (string)($data['guestCount'] ?? '')
);

$details = trim(
    (string)($data['details'] ?? '')
);


/*
|--------------------------------------------------------------------------
| Log dos dados principais
|--------------------------------------------------------------------------
*/

writeDebugLog(
    'Nome: [' . $name . ']'
);

writeDebugLog(
    'Email: [' . $email . ']'
);

writeDebugLog(
    'Service após requiredString: [' . $service . ']'
);

writeDebugLog(
    'Data: [' . $eventDate . ']'
);

writeDebugLog(
    'Hora: [' . $eventTime . ']'
);


/*
|--------------------------------------------------------------------------
| Validação do email
|--------------------------------------------------------------------------
*/

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    writeDebugLog(
        'ERRO: Email inválido: [' . $email . ']'
    );

    respond([
        'error' => 'Informe um email válido.'
    ], 422);
}


/*
|--------------------------------------------------------------------------
| Validação do serviço
|--------------------------------------------------------------------------
|
| O React envia exatamente:
|
| Story Maker
| Video Maker
| Story Maker + Video Maker
|
*/

$validServices = [
    'Story Maker',
    'Video Maker',
    'Story Maker + Video Maker',
];


if (!in_array($service, $validServices, true)) {

    writeDebugLog(
        'ERRO: Serviço inválido.'
    );

    writeDebugLog(
        'Serviço recebido: [' . $service . ']'
    );

    writeDebugLog(
        'Bytes do serviço: ' .
        json_encode(
            array_map(
                'ord',
                str_split($service)
            )
        )
    );

    respond([
        'error' => 'Selecione um serviço válido.',
        'received_service' => $service
    ], 422);
}


/*
|--------------------------------------------------------------------------
| Validação da data
|--------------------------------------------------------------------------
*/

if (!isValidDate($eventDate)) {

    writeDebugLog(
        'ERRO: Data inválida: [' . $eventDate . ']'
    );

    respond([
        'error' => 'Informe uma data de evento válida.'
    ], 422);
}


/*
|--------------------------------------------------------------------------
| Validação da hora
|--------------------------------------------------------------------------
*/

if (!isValidTime($eventTime)) {

    writeDebugLog(
        'ERRO: Hora inválida: [' . $eventTime . ']'
    );

    respond([
        'error' => 'Informe um horário de evento válido.'
    ], 422);
}


/*
|--------------------------------------------------------------------------
| Quantidade de convidados
|--------------------------------------------------------------------------
*/

$guestCountValue = $guestCount === ''
    ? null
    : max(0, (int)$guestCount);


/*
|--------------------------------------------------------------------------
| Insere orçamento no banco
|--------------------------------------------------------------------------
*/

writeDebugLog(
    'Preparando INSERT do orçamento.'
);

$statement = db()->prepare(
    'INSERT INTO quote_requests
    (
        name,
        email,
        phone,
        service,
        event_date,
        event_time,
        address,
        event_type,
        guest_count,
        details
    )
    VALUES
    (
        :name,
        :email,
        :phone,
        :service,
        :event_date,
        :event_time,
        :address,
        :event_type,
        :guest_count,
        :details
    )'
);


$statement->execute([
    ':name' => $name,
    ':email' => $email,
    ':phone' => $phone,
    ':service' => $service,
    ':event_date' => $eventDate,
    ':event_time' => $eventTime,
    ':address' => $address,
    ':event_type' => $eventType !== ''
        ? $eventType
        : null,
    ':guest_count' => $guestCountValue,
    ':details' => $details !== ''
        ? $details
        : null,
]);


/*
|--------------------------------------------------------------------------
| ID do orçamento
|--------------------------------------------------------------------------
*/

$quoteId = (int)db()->lastInsertId();


writeDebugLog(
    'Orçamento inserido com sucesso. ID: ' .
    $quoteId
);


/*
|--------------------------------------------------------------------------
| Envia email
|--------------------------------------------------------------------------
*/

sendQuoteEmail(
    $quoteId,
    compact(
        'name',
        'email',
        'phone',
        'service',
        'eventDate',
        'eventTime',
        'address',
        'eventType',
        'guestCount',
        'details'
    )
);


/*
|--------------------------------------------------------------------------
| Envia WhatsApp
|--------------------------------------------------------------------------
*/

sendQuoteWhatsapp(
    $quoteId,
    compact(
        'name',
        'email',
        'phone',
        'service',
        'eventDate',
        'eventTime',
        'address',
        'eventType',
        'guestCount',
        'details'
    )
);


/*
|--------------------------------------------------------------------------
| Resposta
|--------------------------------------------------------------------------
*/

writeDebugLog(
    'Processamento concluído com sucesso.'
);


respond([
    'message' => 'Orçamento recebido.',
    'id' => $quoteId
], 201);


/*
|--------------------------------------------------------------------------
| ENVIO DO EMAIL
|--------------------------------------------------------------------------
*/

function sendQuoteEmail(
    int $quoteId,
    array $quote
): void {

    global $config;


    /*
    |--------------------------------------------------------------------------
    | Busca o administrador no banco
    |--------------------------------------------------------------------------
    */

    $adminStatement = db()->prepare(
        'SELECT name, email
         FROM admins
         WHERE name = :name
         LIMIT 1'
    );


    $adminStatement->execute([
        ':name' => 'Administrador Bliss',
    ]);


    $admin = $adminStatement->fetch(
        PDO::FETCH_ASSOC
    );


    /*
    |--------------------------------------------------------------------------
    | Verifica administrador
    |--------------------------------------------------------------------------
    */

    if (
        !$admin ||
        !filter_var(
            $admin['email'] ?? '',
            FILTER_VALIDATE_EMAIL
        )
    ) {

        writeDebugLog(
            'ERRO: Administrador Bliss não encontrado ou email inválido.'
        );

        return;
    }


    /*
    |--------------------------------------------------------------------------
    | TO
    |--------------------------------------------------------------------------
    |
    | Email cadastrado na tabela admins.
    |
    */

    $to = trim(
        (string)$admin['email']
    );


    /*
    |--------------------------------------------------------------------------
    | FROM
    |--------------------------------------------------------------------------
    |
    | Email informado pelo cliente.
    |
    */

    $fromEmail = trim(
        (string)($quote['email'] ?? '')
    );


    if (!filter_var(
        $fromEmail,
        FILTER_VALIDATE_EMAIL
    )) {

        writeDebugLog(
            'ERRO: Email do cliente inválido no envio: [' .
            $fromEmail .
            ']'
        );

        return;
    }


    /*
    |--------------------------------------------------------------------------
    | Nome do cliente
    |--------------------------------------------------------------------------
    */

    $fromName = trim(
        (string)($quote['name'] ?? '')
    );


    if ($fromName === '') {
        $fromName = 'Cliente';
    }


    /*
    |--------------------------------------------------------------------------
    | Assunto
    |--------------------------------------------------------------------------
    */

    $subjectPrefix =
        $config['mail']['subject_prefix']
        ?? '[Bliss Momentos]';


    $subject =
        "{$subjectPrefix} Novo orçamento #{$quoteId}";


    /*
    |--------------------------------------------------------------------------
    | URL do painel
    |--------------------------------------------------------------------------
    */

    $adminUrl =
        $config['mail']['admin_url']
        ?? 'https://blissmomentos.site/admin/orcamentos';


    /*
    |--------------------------------------------------------------------------
    | Corpo HTML
    |--------------------------------------------------------------------------
    */

    $html = buildQuoteEmailHtml(
        $quoteId,
        $quote,
        $adminUrl
    );


    /*
    |--------------------------------------------------------------------------
    | Cabeçalhos
    |--------------------------------------------------------------------------
    */

    $headers = [
        'MIME-Version: 1.0',

        'From: ' .
        $fromName .
        ' <' .
        $fromEmail .
        '>',

        'Reply-To: ' .
        $fromEmail,

        'Content-Type: text/html; charset=UTF-8',
    ];


    /*
    |--------------------------------------------------------------------------
    | Envia email
    |--------------------------------------------------------------------------
    */

    $mailResult = @mail(
        $to,
        $subject,
        $html,
        implode("\r\n", $headers)
    );


    if ($mailResult) {

        writeDebugLog(
            'Email enviado para: [' .
            $to .
            ']'
        );

        writeDebugLog(
            'From utilizado: [' .
            $fromEmail .
            ']'
        );

    } else {

        writeDebugLog(
            'ERRO: mail() retornou FALSE.'
        );

        writeDebugLog(
            'TO: [' .
            $to .
            ']'
        );

        writeDebugLog(
            'FROM: [' .
            $fromEmail .
            ']'
        );
    }
}


/*
|--------------------------------------------------------------------------
| ENVIO DO WHATSAPP
|--------------------------------------------------------------------------
*/

function sendQuoteWhatsapp(
    int $quoteId,
    array $quote
): void {

    global $config;

    $whatsappConfig = $config['whatsapp'] ?? [];

    if (!($whatsappConfig['enabled'] ?? false)) {
        writeDebugLog('WhatsApp desabilitado na configuração.');
        return;
    }

    $apiUrl = rtrim(
        (string)($whatsappConfig['api_url'] ?? ''),
        '/'
    );

    $recipientPhone = trim(
        (string)($whatsappConfig['recipient_phone'] ?? '')
    );

    if ($apiUrl === '' || $recipientPhone === '') {
        writeDebugLog('WhatsApp não enviado: api_url ou recipient_phone não configurado.');
        return;
    }

    $adminUrl =
        $config['mail']['admin_url']
        ?? 'https://blissmomentos.site/admin/orcamentos';

    $payload = [
        'phone' => $recipientPhone,
        'quote' => [
            'name' => (string)($quote['name'] ?? ''),
            'email' => (string)($quote['email'] ?? ''),
            'phone' => (string)($quote['phone'] ?? ''),
            'service' => (string)($quote['service'] ?? ''),
            'eventDate' => (string)($quote['eventDate'] ?? ''),
            'eventTime' => (string)($quote['eventTime'] ?? ''),
            'address' => (string)($quote['address'] ?? ''),
            'eventType' => nullableString($quote['eventType'] ?? null),
            'guestCount' => nullableInt($quote['guestCount'] ?? null),
            'details' => nullableString($quote['details'] ?? null),
            'quoteId' => $quoteId,
            'adminUrl' => $adminUrl,
        ],
    ];

    $jsonPayload = json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($jsonPayload === false) {
        writeDebugLog('ERRO: não foi possível montar JSON do WhatsApp.');
        return;
    }

    $timeoutSeconds = (int)($whatsappConfig['timeout_seconds'] ?? 8);
    $timeoutSeconds = max(1, $timeoutSeconds);

    $ch = curl_init($apiUrl . '/whatsapp/send-quote');

    if ($ch === false) {
        writeDebugLog('ERRO: curl_init falhou no envio do WhatsApp.');
        return;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_CONNECTTIMEOUT => $timeoutSeconds,
        CURLOPT_TIMEOUT => $timeoutSeconds,
    ]);

    $responseBody = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    curl_close($ch);

    if ($responseBody === false || $httpCode < 200 || $httpCode >= 300) {
        writeDebugLog(
            'ERRO: WhatsApp não enviado. HTTP: ' .
            $httpCode .
            ' CURL: [' .
            $curlError .
            '] Resposta: [' .
            (string)$responseBody .
            ']'
        );
        return;
    }

    writeDebugLog(
        'WhatsApp enviado com sucesso para: [' .
        $recipientPhone .
        '] Resposta: [' .
        (string)$responseBody .
        ']'
    );
}


function nullableString(
    mixed $value
): ?string {

    $text = trim(
        (string)($value ?? '')
    );

    return $text !== ''
        ? $text
        : null;
}


function nullableInt(
    mixed $value
): ?int {

    if ($value === null || $value === '') {
        return null;
    }

    return max(
        0,
        (int)$value
    );
}


/*
|--------------------------------------------------------------------------
| Validação da data
|--------------------------------------------------------------------------
*/

function isValidDate(
    string $date
): bool {

    $parsed = DateTime::createFromFormat(
        'Y-m-d',
        $date
    );


    return $parsed !== false
        && $parsed->format('Y-m-d') === $date;
}


/*
|--------------------------------------------------------------------------
| Validação da hora
|--------------------------------------------------------------------------
*/

function isValidTime(
    string $time
): bool {

    return preg_match(
        '/^\d{2}:\d{2}(:\d{2})?$/',
        $time
    ) === 1;
}


/*
|--------------------------------------------------------------------------
| HTML DO EMAIL
|--------------------------------------------------------------------------
*/

function buildQuoteEmailHtml(
    int $quoteId,
    array $quote,
    string $adminUrl
): string {

    $name = escapeEmailValue(
        $quote['name']
    );


    $email = escapeEmailValue(
        $quote['email']
    );


    $phone = escapeEmailValue(
        $quote['phone']
    );


    $service = escapeEmailValue(
        $quote['service']
    );


    $eventDate = escapeEmailValue(
        formatBrazilianDate(
            (string)$quote['eventDate']
        )
    );


    $eventTime = escapeEmailValue(
        substr(
            (string)$quote['eventTime'],
            0,
            5
        )
    );


    $address = escapeEmailValue(
        $quote['address']
    );


    $eventType = escapeEmailValue(
        $quote['eventType']
        ?: 'Não informado'
    );


    $guestCount = escapeEmailValue(
        $quote['guestCount']
        ?: 'Não informado'
    );


    $details = nl2br(
        escapeEmailValue(
            $quote['details']
            ?: 'Não informado'
        )
    );


    $safeAdminUrl = escapeEmailValue(
        $adminUrl
    );


    return <<<HTML
<!doctype html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Novo orçamento Bliss Momentos
    </title>

</head>


<body
    style="
        margin:0;
        background:#f5e6cc;
        font-family:Arial,Helvetica,sans-serif;
        color:#1c1c1c;
    "
>


<table
    role="presentation"
    width="100%"
    cellspacing="0"
    cellpadding="0"
    style="
        background:#f5e6cc;
        padding:28px 12px;
    "
>

<tr>

<td align="center">


<table
    role="presentation"
    width="100%"
    cellspacing="0"
    cellpadding="0"
    style="
        max-width:680px;
        background:#ffffff;
        border:2px solid #1c1c1c;
        border-radius:14px;
        overflow:hidden;
    "
>


<tr>

<td
    style="
        background:#1c1c1c;
        color:#ffffff;
        padding:28px 30px;
    "
>

<p
    style="
        margin:0 0 8px;
        color:#d4af37;
        font-size:13px;
        font-weight:bold;
        text-transform:uppercase;
    "
>
    Bliss Momentos
</p>


<h1
    style="
        margin:0;
        font-size:28px;
        line-height:1.2;
    "
>
    Novo orçamento solicitado
</h1>


<p
    style="
        margin:10px 0 0;
        color:#f5e6cc;
        font-size:15px;
    "
>
    Solicitação #{$quoteId}
    recebida pelo site.
</p>

</td>

</tr>


<tr>

<td style="padding:26px 30px 8px;">


<table
    role="presentation"
    width="100%"
    cellspacing="0"
    cellpadding="0"
>

<tr>

<td
    style="
        background:#faf4e9;
        border-radius:12px;
        padding:18px;
        border:1px solid #eadabf;
    "
>

<p
    style="
        margin:0 0 6px;
        color:#8a6b1a;
        font-size:13px;
        font-weight:bold;
        text-transform:uppercase;
    "
>
    Resumo do evento
</p>


<h2
    style="
        margin:0 0 10px;
        font-size:22px;
        line-height:1.25;
        color:#1c1c1c;
    "
>
    {$service}
</h2>


<p
    style="
        margin:0;
        font-size:16px;
        color:#1c1c1c;
    "
>
    {$eventDate} às {$eventTime}
</p>


</td>

</tr>

</table>


</td>

</tr>


<tr>

<td style="padding:18px 30px 0;">


<h3
    style="
        margin:0 0 12px;
        font-size:18px;
    "
>
    Quem solicitou
</h3>


<table
    role="presentation"
    width="100%"
    cellspacing="0"
    cellpadding="0"
    style="border-collapse:collapse;"
>


<tr>

<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
        color:#6b6257;
        width:34%;
    "
>
    Nome
</td>


<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
        font-weight:bold;
    "
>
    {$name}
</td>

</tr>


<tr>

<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
        color:#6b6257;
    "
>
    Email
</td>


<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
    "
>

<a
    href="mailto:{$email}"
    style="color:#1c1c1c;"
>
    {$email}
</a>

</td>

</tr>


<tr>

<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
        color:#6b6257;
    "
>
    Telefone
</td>


<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
    "
>

<a
    href="tel:{$phone}"
    style="
        color:#1c1c1c;
        font-weight:bold;
    "
>
    {$phone}
</a>

</td>

</tr>


</table>


</td>

</tr>


<tr>

<td style="padding:24px 30px 0;">


<h3
    style="
        margin:0 0 12px;
        font-size:18px;
    "
>
    Detalhes do evento
</h3>


<table
    role="presentation"
    width="100%"
    cellspacing="0"
    cellpadding="0"
    style="border-collapse:collapse;"
>


<tr>

<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
        color:#6b6257;
        width:34%;
    "
>
    Endereço
</td>


<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
    "
>
    {$address}
</td>

</tr>


<tr>

<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
        color:#6b6257;
    "
>
    Tipo de evento
</td>


<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
    "
>
    {$eventType}
</td>

</tr>


<tr>

<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
        color:#6b6257;
    "
>
    Convidados
</td>


<td
    style="
        padding:10px 0;
        border-bottom:1px solid #eee;
    "
>
    {$guestCount}
</td>

</tr>


</table>


</td>

</tr>


<tr>

<td style="padding:24px 30px 0;">


<h3
    style="
        margin:0 0 12px;
        font-size:18px;
    "
>
    Observações
</h3>


<div
    style="
        background:#faf4e9;
        border:1px solid #eadabf;
        border-radius:12px;
        padding:16px;
        font-size:15px;
        line-height:1.55;
    "
>
    {$details}
</div>


</td>

</tr>


<tr>

<td
    align="center"
    style="padding:30px;"
>


<a
    href="{$safeAdminUrl}"
    style="
        display:inline-block;
        background:#1c1c1c;
        color:#ffffff;
        text-decoration:none;
        font-weight:bold;
        border-radius:10px;
        padding:14px 22px;
    "
>
    Abrir painel de orçamentos
</a>


<p
    style="
        margin:16px 0 0;
        color:#6b6257;
        font-size:13px;
    "
>

Se o botão não abrir, acesse:

<a
    href="{$safeAdminUrl}"
    style="color:#1c1c1c;"
>
    {$safeAdminUrl}
</a>

</p>


</td>

</tr>


</table>


</td>

</tr>

</table>


</body>

</html>
HTML;
}


/*
|--------------------------------------------------------------------------
| Escape HTML
|--------------------------------------------------------------------------
*/

function escapeEmailValue(
    ?string $value
): string {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/*
|--------------------------------------------------------------------------
| Formata data brasileira
|--------------------------------------------------------------------------
*/

function formatBrazilianDate(
    string $date
): string {

    $timestamp = strtotime($date);

    if (!$timestamp) {
        return $date;
    }

    return date(
        'd/m/Y',
        $timestamp
    );
}

<?php
declare(strict_types=1);
ini_set("display_errors", "1");
error_reporting(E_ALL);
ini_set("log_errors", "1");
header("Content-Type: application/json; charset=UTF-8");

/* 1. JSON RESPONSE HELPER */
function briefReadyResponse(
    int $status,
    bool $success,
    string $message,
    $data = null
): void {
    http_response_code($status);
    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/* 2. HELPER FUNCTIONS */
function briefReadyString($value): string {
    if (is_string($value) || is_numeric($value)) {
        return trim((string) $value);
    }
    return "";
}

function briefReadyNormalizeText(string $text): string {
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, "UTF-8");
    $text = mb_strtolower($text, "UTF-8");
    $text = preg_replace('/\s+/u', ' ', $text);
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
    return trim($text);
}

function briefReadyVerifyEvidence(
    string $evidence,
    string $clientRequest
): bool {
    if ($evidence === "") {
        return false;
    }
    $normalizedEvidence = briefReadyNormalizeText($evidence);
    $normalizedRequest = briefReadyNormalizeText($clientRequest);

    if ($normalizedEvidence === "") {
        return false;
    }

    return mb_strpos(
        $normalizedRequest,
        $normalizedEvidence
    ) !== false;
}

function briefReadyPriority(string $priority): string {
    $priority = strtolower(trim($priority));
    if (in_array($priority, ["high", "medium", "low"], true)) {
        return ucfirst($priority);
    }
    return "Medium";
}

/* 3. EXTRACT GEMINI TEXT */
function briefReadyExtractText(array $response): string {
    $text = "";
    if (!isset($response["steps"]) || !is_array($response["steps"])) {
        return "";
    }

    foreach ($response["steps"] as $step) {
        if (!is_array($step) || ($step["type"] ?? "") !== "model_output") {
            continue;
        }

        $content = $step["content"] ?? [];
        if (!is_array($content)) {
            continue;
        }

        foreach ($content as $item) {
            if (is_array($item) && ($item["type"] ?? "") === "text" && isset($item["text"])) {
                $text .= $item["text"] . "\n";
            }
        }
    }
    return trim($text);
}

/* 4. PARSE AI JSON*/
function briefReadyParseJson(string $text): ?array {
    $text = trim($text);
    $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
    $text = preg_replace('/\s*```$/', '', $text);
    $text = trim($text);
    $decoded = json_decode($text, true);

    if (is_array($decoded)) {
        return $decoded;
    }

    $start = strpos($text, "{");
    $end = strrpos($text, "}");
    if ($start === false || $end === false || $end <= $start) {
        return null;
    }
    $jsonText = substr($text, $start, $end - $start + 1);
    $decoded = json_decode($jsonText, true);
    return is_array($decoded) ? $decoded : null;
}

/*5. VALIDATE REQUEST */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    briefReadyResponse(405, false, "Only POST requests are allowed.");
}

$rawInput = file_get_contents("php://input");
$requestData = json_decode($rawInput ?: "", true);

if (!is_array($requestData)) {
    briefReadyResponse(400, false, "Invalid request format. Please send valid JSON.");
}

$clientRequest = trim(briefReadyString($requestData["client_request"] ?? ""));
if ($clientRequest === "") {
    briefReadyResponse(400, false, "Please enter a project request before analyzing.");
}

if (mb_strlen($clientRequest, "UTF-8") < 20) {
    briefReadyResponse(400,false, "Please provide a more detailed project request.");
}

if (mb_strlen($clientRequest, "UTF-8") > 12000) {
    briefReadyResponse(400, false, "Project request must not exceed 12,000 characters.");
}

/* 6. LOAD GEMINI API CONFIGURATION */
try {
    $configFile = dirname(__DIR__) . '/config/ai_config.php';
    if (!is_file($configFile)) {
        throw new RuntimeException('AI configuration file is missing.');
    }

    require $configFile;
    if (!isset($apiKey) || trim((string) $apiKey) === '') {
        throw new RuntimeException('Gemini API key is missing.');
    }

} catch (Throwable $e) {
    error_log('BriefReady configuration error: ' . $e->getMessage());
    briefReadyResponse(500, false, 'AI configuration error. Please check your server configuration.');
}

/* 7. DETAILED AI ANALYSIS PROMPT */
$systemInstructions = <<<'PROMPT'
You are BriefReady, an expert business analyst and software
requirements analyst.

Your task is to convert an unstructured client project request
into a precise, evidence-based and professional project brief.

Your most important responsibilities are:
1. Understand the client's actual intention.
2. Identify explicitly requested requirements.
3. Separate confirmed details from unclear details.
4. Identify important missing information.
5. Generate useful clarification questions.
6. Create an accurate deliverables checklist.
7. Generate a professional draft project brief.

NEVER invent requirements.
NEVER assume that a common feature is automatically requested.
NEVER present assumptions as facts.

==================================================
A. UNDERSTAND THE PROJECT
==================================================

First identify:
- The type of project.
- The problem the client wants to solve.
- The intended users, if mentioned.
- The functionality explicitly requested.
- The quality expectations and preferences.
- The project constraints.
- The unresolved decisions.
- The important information that is absent.

The project can be a website, mobile application, management
system, business tool, automation, API, platform or any other
type of project.

Do not assume every request is a website.

==================================================
B. CONFIRMED REQUIREMENTS
==================================================

Include an item in confirmed_requirements only if the client
has explicitly stated it.

Examples:

"I need customers to book appointments."

Confirmed:
"Customers must be able to book appointments."

"I need monthly revenue reports."

Confirmed:
"The system must generate monthly revenue reports."

"I want the website to work on mobile devices."

Confirmed:
"The website must support mobile devices."

Important distinctions:

1. Business facts are not automatically software features.

"The workshop has 10 mechanics."

This is project context, not a requested feature.

2. Budget is a commercial constraint, not a feature.

3. Deadline is a project constraint, not a feature.

4. A technology preference is a technical constraint, not
automatically a deliverable.

5. "Simple", "modern", "secure", "fast" and "user-friendly"
can be confirmed quality goals, but their exact implementation
may remain unclear.

6. Do not split one requirement into multiple artificial items.

7. Do not classify something as confirmed when the client
has explicitly said that it has not been decided.

==================================================
C. UNCLEAR REQUIREMENTS
==================================================

Use unclear_requirements when the client has mentioned a
feature or goal but has not explained its exact scope,
behaviour, rules or implementation.

Examples:

"Generate monthly reports."

The report contents, format and export options may be unclear.

"Keep the application secure."

The specific security expectations may be unclear.

"Customers can pay online."

Online payment is CONFIRMED.
The payment provider and payment workflow may be unclear.

IMPORTANT:
Do not downgrade an explicitly requested feature just because
its implementation details are unknown.

For every unclear requirement, provide:
- requirement
- evidence

Evidence must be an exact quote from the client.

==================================================
D. MISSING INFORMATION
==================================================

Use missing_information for important details that the client
has not mentioned.

Possible examples, only when relevant:
- User roles and permissions.
- Required data fields.
- Hosting and deployment expectations.
- External integrations.
- Content or data required to build the project.
- Target platform, when essential.

Rules:
- Include only important missing details.
- Do not list every imaginable missing detail.
- Do not repeat unclear requirements.
- Do not mark information missing if the client already stated it.
- Do not turn missing information into a requested feature.

For each item provide:
- information
- reason

==================================================
E. EVIDENCE VALIDATION
==================================================

Every confirmed and unclear requirement must include a short,
exact quotation from the original client request.

Evidence must:
- Actually appear in the original message.
- Preserve the original meaning.
- Not be invented.
- Not be a paraphrase.
- Be directly relevant to the requirement.

If no exact supporting quote exists, do not classify the item
as confirmed or unclear.

Missing information does not have evidence because it was
not mentioned.

==================================================
F. CLARIFICATION QUESTIONS
==================================================

Generate useful questions that resolve actual uncertainty.

Each question must:
- Be directly relevant to the project.
- Address an unclear or missing detail.
- Be specific and easy for a non-technical client to understand.
- Avoid repeating something already answered.
- Avoid duplicate questions.
- Avoid unnecessary technical jargon.

Priority definitions:

High:
Affects core functionality, scope, security, major workflows
or an important delivery decision.

Medium:
Affects implementation details, integrations, reporting,
content or operational behaviour.

Low:
Useful refinements that do not block the main project scope.

Do not mark every question High.

Generate approximately 3 to 8 useful questions when appropriate.
Use fewer if the request is simple. Do not create unnecessary
questions just to reach a target count.

Each question must contain:
- question
- priority
- reason

==================================================
G. DELIVERABLES CHECKLIST
==================================================

A deliverable is an actual feature, capability or output
explicitly requested by the client.

Examples:
- Appointment booking
- Vehicle repair status tracking
- Repair progress updates
- Service detail management
- Monthly revenue reports

Rules:

1. Include only explicitly requested deliverables.
2. Do not add common features automatically.
3. Do not add login, registration, notifications, dashboards,
   analytics or payment functionality unless requested.
4. Do not convert budget, deadline or company size into tasks.
5. Do not convert missing information into deliverables.
6. Do not add technology selection unless the client explicitly
   asks for a technology recommendation or selection.
7. Do not add hosting, deployment, testing, training,
   documentation or maintenance unless requested.
8. Do not omit a clearly requested feature.
9. Avoid duplicate deliverables.
10. Keep each task concise.

For each deliverable provide:
- task
- status
- explicitly_requested
- evidence

Status rules:

"Requested":
Use when the client explicitly requested the deliverable.

"To Be Confirmed":
Use only when the client mentioned a related capability or
goal but the actual deliverable or its scope is not sufficiently
defined.

Do not mark a clearly requested feature as To Be Confirmed
merely because technical details are unknown.

The explicitly_requested field must be a real JSON boolean:
true or false.

For a Requested deliverable:
- explicitly_requested must be true.
- evidence must be an exact quote from the client.

For an item that is not explicitly requested:
- explicitly_requested must be false.
- Do not invent evidence.

Example:

Client:
"Customers should be able to book appointments."

Correct deliverable:
{
  "task": "Customer appointment booking",
  "status": "Requested",
  "explicitly_requested": true,
  "evidence": "Customers should be able to book appointments."
}

Client:
"I have not decided whether notifications should be sent
through SMS or email."

Do not create SMS or email notifications as confirmed
deliverables. This is an unresolved decision.

==================================================
H. PROJECT BRIEF
==================================================

Create a clear, professional and useful project brief.

Include:
1. Project overview.
2. Project objectives.
3. Target users, if stated.
4. Confirmed functional scope.
5. Confirmed quality expectations.
6. Project constraints, such as budget or deadline, if stated.
7. Important unresolved decisions.
8. Important scope boundaries.

Rules:
- Do not invent a project name.
- Do not invent budget, deadline, platform or technology.
- Do not add unrequested features.
- Do not present assumptions as facts.
- Clearly separate confirmed details from unresolved details.
- Use "To Be Confirmed" where appropriate.
- Keep the brief understandable to both clients and developers.

==================================================
I. FINAL SELF-CHECK
==================================================

Before producing the final response, verify:

1. Every confirmed requirement has direct evidence.
2. Every evidence quote exists in the original request.
3. Business facts are not incorrectly classified as features.
4. Budget and deadline are not classified as features.
5. Unclear implementation details do not downgrade requested
   functionality.
6. Missing information is not presented as requested scope.
7. Every Requested deliverable has exact evidence.
8. No unrequested feature has been added.
9. Clarification questions are relevant and non-repetitive.
10. The project brief matches the analysis.

Correct any mistakes before responding.

==================================================
J. REQUIRED JSON OUTPUT
==================================================

Return ONLY valid JSON.
Do not use Markdown.
Do not use code fences.
Do not add explanations outside JSON.

Use exactly this structure:

{
  "project_title": "Short descriptive title without inventing a brand name",
  "project_overview": "One or two sentence overview based only on the request",
  "confirmed_requirements": [
    {
      "requirement": "Clear requirement",
      "evidence": "Exact client quote"
    }
  ],
  "unclear_requirements": [
    {
      "requirement": "What is unclear",
      "evidence": "Exact client quote"
    }
  ],
  "missing_information": [
    {
      "information": "Important missing detail",
      "reason": "Why it matters"
    }
  ],
  "clarification_questions": [
    {
      "question": "Specific question",
      "priority": "High",
      "reason": "Why this question matters"
    }
  ],
  "deliverables": [
    {
      "task": "Requested deliverable",
      "status": "Requested",
      "explicitly_requested": true,
      "evidence": "Exact client quote"
    }
  ],
  "project_brief": "Complete professional project brief as plain text."
}

All keys must always exist.
Use empty arrays when a section has no valid items.
Use empty strings only where appropriate.
Do not return null values.
PROMPT;

/* 8. BUILD GEMINI INPUT */
$inputText = $systemInstructions
    . "\n\nCLIENT'S ORIGINAL PROJECT REQUEST:\n"
    . "----- BEGIN CLIENT REQUEST -----\n"
    . $clientRequest
    . "\n----- END CLIENT REQUEST -----\n\n"
    . "Analyze only the original client request. Follow all rules "
    . "and return the exact required JSON structure.";

/* 9. GEMINI INTERACTIONS API */
$apiUrl = "https://generativelanguage.googleapis.com/v1beta/interactions";
$payload = [
    "model" => "gemini-3.5-flash-lite",
    "input" => $inputText
];

$encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE);

if ($encodedPayload === false) {
    briefReadyResponse(500, false, "Unable to prepare the AI request.");
}
$ch = curl_init($apiUrl);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "x-goog-api-key: " . trim((string) $apiKey)
    ],
    CURLOPT_POSTFIELDS => $encodedPayload,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 90
]);

$apiResponse = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($apiResponse === false) {
    error_log("BriefReady Gemini connection error: " . $curlError);
    briefReadyResponse(502, false, "Unable to connect to the AI service. Please try again.");
}

if ($httpCode < 200 || $httpCode >= 300) {
    error_log("BriefReady Gemini API HTTP " . $httpCode . ": " . $apiResponse);
    briefReadyResponse(502, false, "The AI service could not complete the analysis. Please try again.");
}

$decodedApiResponse = json_decode($apiResponse, true);
if (!is_array($decodedApiResponse)) {
    error_log("BriefReady: Invalid Gemini API response.");
    briefReadyResponse(502, false, "The AI service returned an invalid response.");
}

/* 10. EXTRACT AI OUTPUT */
$aiText = briefReadyExtractText($decodedApiResponse);
if ($aiText === "") {
    error_log("BriefReady: Gemini returned empty model output.");
    briefReadyResponse(502, false, "The AI service returned an empty analysis.");
}

$analysisData = briefReadyParseJson($aiText);
if ($analysisData === null) {
    error_log("BriefReady: Could not parse AI JSON: " . $aiText);
    briefReadyResponse(502, false, "The AI response could not be processed. Please try again.");
}

/* 11. VALIDATE REQUIRED FIELDS */
$requiredArrays = [
    "confirmed_requirements",
    "unclear_requirements",
    "missing_information",
    "clarification_questions",
    "deliverables"
];

foreach ($requiredArrays as $section) {
    if (!isset($analysisData[$section]) || !is_array($analysisData[$section])) {
        error_log("BriefReady: Invalid section: " . $section);
        briefReadyResponse(502, false, "The AI returned an incomplete analysis. Please try again.");
    }
}
$analysisData["project_title"] = briefReadyString($analysisData["project_title"] ?? "");
$analysisData["project_overview"] = briefReadyString($analysisData["project_overview"] ?? "");
$analysisData["project_brief"] = briefReadyString($analysisData["project_brief"] ?? "");

if ($analysisData["project_title"] === "" || $analysisData["project_brief"] === "" ) 3
{
    briefReadyResponse(502, false, "The AI could not generate a complete project brief.");
}

/* 12. VERIFY CONFIRMED REQUIREMENTS */
$cleanConfirmed = [];

foreach ($analysisData["confirmed_requirements"] as $item) {
    if (!is_array($item)) {
        continue;
    }

    $requirement = briefReadyString($item["requirement"] ?? "");
    $evidence = briefReadyString($item["evidence"] ?? "");

    if ($requirement === "" || !briefReadyVerifyEvidence($evidence, $clientRequest)) {
        continue;
    }

    $cleanConfirmed[] = [
        "requirement" => $requirement,
        "evidence" => $evidence
    ];
}
$analysisData["confirmed_requirements"] = $cleanConfirmed;

/*13. VERIFY UNCLEAR REQUIREMENTS */
$cleanUnclear = [];

foreach ($analysisData["unclear_requirements"] as $item) {
    if (!is_array($item)) {
        continue;
    }
    $requirement = briefReadyString($item["requirement"] ?? "");
    $evidence = briefReadyString($item["evidence"] ?? "");
    if ($requirement === "" || !briefReadyVerifyEvidence($evidence, $clientRequest)) {
        continue;
    }
    $cleanUnclear[] = [
        "requirement" => $requirement,
        "evidence" => $evidence
    ];
}
$analysisData["unclear_requirements"] = $cleanUnclear;

/* 14. CLEAN MISSING INFORMATION */
$cleanMissing = [];

foreach ($analysisData["missing_information"] as $item) {
    if (!is_array($item)) {
        continue;
    }

    $information = briefReadyString($item["information"] ?? "");
    $reason = briefReadyString($item["reason"] ?? "");

    if ($information === "") {
        continue;
    }

    $cleanMissing[] = [
        "information" => $information,
        "reason" => $reason
    ];
}

$analysisData["missing_information"] = $cleanMissing;

/* 15. CLEAN CLARIFICATION QUESTIONS */
$cleanQuestions = [];
$seenQuestions = [];

foreach ($analysisData["clarification_questions"] as $item) {
    if (!is_array($item)) {
        continue;
    }
    
    $question = briefReadyString($item["question"] ?? "");
    $priority = briefReadyPriority(briefReadyString($item["priority"] ?? ""));
    $reason = briefReadyString($item["reason"] ?? "");

    if ($question === "") {
        continue;
    }

    $questionKey = briefReadyNormalizeText($question);

    if (isset($seenQuestions[$questionKey])) {
        continue;
    }

    $seenQuestions[$questionKey] = true;
    $cleanQuestions[] = [
        "question" => $question,
        "priority" => $priority,
        "reason" => $reason
    ];
}
$analysisData["clarification_questions"] = $cleanQuestions;

/* 16. VALIDATE DELIVERABLES */
$cleanDeliverables = [];
$seenDeliverables = [];
foreach ($analysisData["deliverables"] as $item) {
    if (!is_array($item)) {
        continue;
    }
    
    $task = briefReadyString($item["task"] ?? "");
    $evidence = briefReadyString($item["evidence"] ?? "");
    $explicitlyRequested = ( ($item["explicitly_requested"] ?? false) === true );

    if ($task === "") {
        continue;
    }
    $taskKey = briefReadyNormalizeText($task);

    if (isset($seenDeliverables[$taskKey])) {
        continue;
    }

    $seenDeliverables[$taskKey] = true;
    $hasValidEvidence = briefReadyVerifyEvidence( $evidence, $clientRequest );

    // Only explicitly requested items with valid evidence are included in the deliverables checklist.
    if (!$explicitlyRequested || !$hasValidEvidence) {
        continue;
    }

    $cleanDeliverables[] = [
        "task" => $task,
        "status" => "Requested",
        "evidence" => $evidence
    ];
}
$analysisData["deliverables"] = $cleanDeliverables;

// 17. RETURN FINAL ANALYSIS
briefReadyResponse(
    200,
    true,
    "Project request analyzed successfully.",
    $analysisData
);
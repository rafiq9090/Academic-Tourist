<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    if (!empty($message)) {
        // Call AI service here, for example, OpenAI API
        $response = aiChat($message);

        // Return response as JSON
        echo json_encode(['reply' => $response]);
    } else {
        echo json_encode(['reply' => 'Sorry, I didn\'t catch that. Can you please try again?']);
    }
}

// Function to interact with an AI model (e.g., OpenAI GPT)
function aiChat($userMessage) {
    // Example for OpenAI API - replace with your actual API call logic
    $apiKey = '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';
    $url = 'https://api.openai.com/v1/completions';

    // Instruction to guide the assistant's behavior
    $instruction = "You are the friendly travel assistant for our website.\n"
        . "Only help with topics related to our travel services, tour packages, pricing, booking, schedules, destinations on this site, and account/help topics for this site.\n"
        . "If the user asks for something unrelated to this website, politely say you can only help with our travel services and packages, and offer to help with a relevant topic instead.\n"
        . "If the user's message IS related to our website, do not say any disclaimer. Continue the conversation helpfully: answer concisely, ask a relevant follow‑up, and offer booking assistance when appropriate.\n"
        . "Known package: 'Cox's Bazar Getaway' — 3 days in Cox's Bazar, price ৳15,000.";

    $data = [
        'model' => 'text-davinci-003',
        'prompt' => $instruction . "\n\nUser: " . $userMessage . "\nAssistant:",
        'max_tokens' => 200,
        'temperature' => 0.5
    ];

    $options = [
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/json' . "\r\n" . 'Authorization: Bearer ' . $apiKey,
            'content' => json_encode($data)
        ]
    ];

    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === FALSE) {
        return "Sorry, there was an error processing your request.";
    }
    
    $response = json_decode($result, true);
    return $response['choices'][0]['text'] ?? "Sorry, I didn't understand that.";
}
?>

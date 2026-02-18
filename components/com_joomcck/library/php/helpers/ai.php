<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

class AiHelper
{
	public static function getClient()
	{
		$params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
		$provider = $params->get('ai_provider', 'ollama');
		$baseUrl = $params->get('ai_base_url', 'http://localhost:11434');
		$model = $params->get('ai_model', 'llama3');
		$apiKey = $params->get('ai_api_key', '');

		return [
			'provider' => $provider,
			'base_url' => $baseUrl,
			'model' => $model,
			'api_key' => $apiKey
		];
	}

	public static function chat($messages, $tools = [])
	{
		$clientInfo = self::getClient();
		$url = $clientInfo['base_url'];

		if($clientInfo['provider'] == 'ollama')
		{
			$url = rtrim($url, '/') . '/api/chat';
		}
		elseif($clientInfo['provider'] == 'lmstudio')
		{
			$url = rtrim($url, '/') . '/v1/chat/completions';
		}
		elseif($clientInfo['provider'] == 'ollama_cloud')
		{
			$url = 'https://ollama.com/api/chat';
		}

		$data = [
			'model'  => $clientInfo['model'],
			'messages' => $messages,
			'stream' => FALSE
		];

		if(!empty($tools))
		{
			$data['tools'] = $tools;
		}

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($ch, CURLOPT_POST, TRUE);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

		$headers = ['Content-Type: application/json'];
		if($clientInfo['api_key'])
		{
			$headers[] = 'Authorization: Bearer ' . $clientInfo['api_key'];
		}
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		if ($httpCode >= 400) {
			return ['error' => 'API Error: ' . $httpCode, 'response' => $response];
		}

		$result = json_decode($response, TRUE);

		if(!$result)
		{
			return ['error' => 'Invalid JSON response', 'response' => $response];
		}

		// Normalize response format between Ollama and OpenAI-compatible (LM Studio)
		if (isset($result['choices'][0]['message'])) {
			// OpenAI format
			return ['message' => $result['choices'][0]['message']];
		}

		if (isset($result['message'])) {
			return $result;
		}

		return ['error' => 'Unknown response format', 'response' => $result];
	}
}

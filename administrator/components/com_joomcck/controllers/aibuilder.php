<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

// Include site-side API to get all helpers and paths
require_once JPATH_ROOT . '/components/com_joomcck/api.php';

class JoomcckControllerAibuilder extends MControllerBase
{
	public function __construct($config = array())
	{
		parent::__construct($config);

		// Ensure only administrators can access
		if(!\Joomla\CMS\Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_joomcck'))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}
	}

	public function chat()
	{
		if (!\Joomla\CMS\Session\Session::checkToken('post'))
		{
			AjaxHelper::error('Invalid Token');
		}

		$input = \Joomla\CMS\Factory::getApplication()->input;
		$user_message = $input->getString('message');
		$history_json = $input->getString('history', '[]');
		$history = json_decode($history_json, true) ?: [];

		if (!$user_message) {
			AjaxHelper::error('No message');
		}

		$system_prompt = [
			'role' => 'system',
			'content' => "You are a JoomCCK AI Builder, an expert in Joomla and YOOtheme Pro. " .
				"Your goal is to help users build complex content structures using JoomCCK. " .
				"Always prefer YOOtheme Pro standards for layout and display. " .
				"When a user asks to build something, use the provided tools to create sections, content types, and fields. " .
				"Provide clear explanations of what you have built and how the user can access it."
		];

		$messages = array_merge([$system_prompt], $history);
		$messages[] = ['role' => 'user', 'content' => $user_message];

		$tools = $this->getToolDefinitions();

		$response = AiHelper::chat($messages, $tools);

		if (isset($response['message']['tool_calls'])) {
			$tool_calls = $response['message']['tool_calls'];
			$messages[] = $response['message'];

			foreach ($tool_calls as $tool_call) {
				$function_name = $tool_call['function']['name'];
				$arguments = $tool_call['function']['arguments'];
				if (is_string($arguments)) {
					$arguments = json_decode($arguments, true);
				}

				$result = $this->executeTool($function_name, $arguments);

				$messages[] = [
					'role' => 'tool',
					'tool_call_id' => $tool_call['id'] ?? 'call_'.uniqid(),
					'name' => $function_name,
					'content' => json_encode($result)
				];
			}

			// Get final response from AI after tool execution
			$response = AiHelper::chat($messages);
		}

		AjaxHelper::send([
			'message' => $response['message']['content'] ?? 'Thinking...',
			'history' => array_merge($history, [['role' => 'user', 'content' => $user_message], $response['message']])
		]);
	}

	private function getToolDefinitions()
	{
		return [
			[
				'type' => 'function',
				'function' => [
					'name' => 'createSection',
					'description' => 'Create a new JoomCCK section',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'name' => ['type' => 'string'],
							'alias' => ['type' => 'string'],
							'description' => ['type' => 'string']
						],
						'required' => ['name']
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'createType',
					'description' => 'Create a new content type (CType) for a section',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'name' => ['type' => 'string'],
							'section_id' => ['type' => 'integer'],
							'description' => ['type' => 'string']
						],
						'required' => ['name', 'section_id']
					]
				]
			],
			[
				'type' => 'function',
				'function' => [
					'name' => 'addField',
					'description' => 'Add a field to a content type',
					'parameters' => [
						'type' => 'object',
						'properties' => [
							'label' => ['type' => 'string'],
							'field_type' => ['type' => 'string', 'enum' => ['text', 'textarea', 'select', 'image', 'digits', 'datetime']],
							'type_id' => ['type' => 'integer'],
							'required' => ['type' => 'boolean']
						],
						'required' => ['label', 'field_type', 'type_id']
					]
				]
			]
		];
	}

	private function executeTool($name, $args)
	{
		switch ($name) {
			case 'createSection':
				return $this->_createSection($args);
			case 'createType':
				return $this->_createType($args);
			case 'addField':
				return $this->_addField($args);
		}
		return ['error' => 'Tool not found'];
	}

	private function _createSection($args)
	{
		$table = \Joomla\CMS\Table\Table::getInstance('Section', 'JoomcckTable');
		$data = [
			'name' => $args['name'],
			'alias' => $args['alias'] ?? \Joomla\CMS\Application\ApplicationHelper::stringURLSafe($args['name']),
			'description' => $args['description'] ?? '',
			'published' => 1,
			'access' => 1
		];
		if ($table->save($data)) {
			return ['success' => true, 'id' => $table->id, 'name' => $table->name];
		}
		return ['success' => false, 'error' => $table->getError()];
	}

	private function _createType($args)
	{
		$table = \Joomla\CMS\Table\Table::getInstance('Type', 'JoomcckTable');
		$data = [
			'name' => $args['name'],
			'description' => $args['description'] ?? '',
			'published' => 1
		];
		if ($table->save($data)) {
			// Link to section
			$section = \Joomla\CMS\Table\Table::getInstance('Section', 'JoomcckTable');
			$section->load($args['section_id']);
			$params = new \Joomla\Registry\Registry($section->params);
			$types = (array)$params->get('general.type', []);
			$types[] = $table->id;
			$params->set('general.type', array_unique($types));
			$section->params = $params->toString();
			$section->store();

			return ['success' => true, 'id' => $table->id, 'name' => $table->name];
		}
		return ['success' => false, 'error' => $table->getError()];
	}

	private function _addField($args)
	{
		$table = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
		$data = [
			'label' => $args['label'],
			'field_type' => $args['field_type'],
			'type_id' => $args['type_id'],
			'published' => 1,
			'key' => md5(microtime()),
			'params' => json_encode(['core' => ['required' => $args['required'] ?? 0]])
		];
		if ($table->save($data)) {
			return ['success' => true, 'id' => $table->id, 'label' => $table->label];
		}
		return ['success' => false, 'error' => $table->getError()];
	}
}

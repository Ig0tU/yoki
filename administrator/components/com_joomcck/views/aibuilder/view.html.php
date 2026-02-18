<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

class JoomcckViewAibuilder extends MViewBase
{
	public function display($tpl = null)
	{
		// Ensure only administrators can access
		if(!\Joomla\CMS\Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_joomcck'))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		$doc = \Joomla\CMS\Factory::getDocument();
		$doc->addScriptOptions('com_joomcck.aibuilder', [
			'root' => \Joomla\CMS\Uri\Uri::root(),
			'token' => \Joomla\CMS\Session\Session::getFormToken()
		]);

		\Joomla\CMS\HTML\HTMLHelper::_('jquery.framework');

		parent::display($tpl);
	}
}

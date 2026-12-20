<?php

namespace Demo\Portal\XF\Admin\Controller;

use XF\Entity\AbstractNode;
use XF\Entity\Node;
use XF\Mvc\FormAction;

/**
 * Extends XF\Admin\Controller\ForumController (registered in class_extensions.xml)
 * to save the checkbox the template modification adds to the forum edit form.
 */
class ForumController extends XFCP_ForumController
{
	protected function saveTypeData(FormAction $form, Node $node, AbstractNode $data)
	{
		parent::saveTypeData($form, $node, $data);

		/** @var \XF\Entity\Forum $data */
		$data->demo_portal_auto_feature = $this->filter('demo_portal_auto_feature', 'bool');
	}
}

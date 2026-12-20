<?php

namespace Demo\Portal;

use XF\Mvc\Entity\Entity;
use XF\Mvc\Entity\Manager;
use XF\Mvc\Entity\Structure;

class Listener
{
	/**
	 * entity_structure, hint XF\Entity\Forum: declare the column Setup adds to
	 * xf_forum so the Forum entity can read and save it.
	 */
	public static function forumEntityStructure(Manager $em, Structure &$structure)
	{
		$structure->columns['demo_portal_auto_feature'] = ['type' => Entity::BOOL, 'default' => false];
	}
}

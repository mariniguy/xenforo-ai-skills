<?php

namespace Demo\Portal\XF\Entity;

use XF\Mvc\Entity\Structure;

/**
 * Extends XF\Entity\Thread (registered in class_extensions.xml).
 *
 * RELATIONS
 * @property-read \Demo\Portal\Entity\FeaturedThread|null $DemoPortalFeatured
 */
class Thread extends XFCP_Thread
{
	// Lifecycle hooks run for every save and delete, whichever controller,
	// service, inline moderation action or job caused it.

	protected function _postSave()
	{
		parent::_postSave();

		/** @var \Demo\Portal\Repository\FeaturedThread $repo */
		$repo = $this->repository('Demo\Portal:FeaturedThread');

		if ($this->isInsert()
			&& $this->discussion_state == 'visible'
			&& $this->Forum
			&& $this->Forum->demo_portal_auto_feature
		)
		{
			$repo->featureThread($this, 0); // 0 = featured automatically
		}
		else if ($this->isUpdate()
			&& $this->isChanged('discussion_state')
			&& $this->discussion_state != 'visible'
		)
		{
			$repo->unfeatureThread($this);
		}
	}

	protected function _postDelete()
	{
		parent::_postDelete();

		$this->db()->delete('xf_demo_portal_featured_thread', 'thread_id = ?', $this->thread_id);
	}

	// Core declares getStructure() without a return type, so this does too.
	public static function getStructure(Structure $structure)
	{
		$structure = parent::getStructure($structure);

		// Prefix relations you add to core entities with your add-on name.
		$structure->relations['DemoPortalFeatured'] = [
			'entity' => 'Demo\Portal:FeaturedThread',
			'type' => self::TO_ONE,
			'conditions' => 'thread_id',
			'primary' => true,
		];

		return $structure;
	}
}

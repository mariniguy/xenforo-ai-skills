<?php

namespace Demo\Portal\Finder;

use XF\Mvc\Entity\Finder;

class FeaturedThread extends Finder
{
	public function forPortal()
	{
		$visitor = \XF::visitor();

		$this->with([
			'Thread',
			'Thread.User',
			'Thread.FirstPost',
			'Thread.Forum',
			// load the visitor's node permissions with the rows, so canView()
			// below costs no extra queries
			'Thread.Forum.Node.Permissions|' . $visitor->permission_combination_id,
		]);
		$this->where('Thread.discussion_state', 'visible');
		$this->setDefaultOrder('featured_date', 'DESC');

		return $this;
	}
}

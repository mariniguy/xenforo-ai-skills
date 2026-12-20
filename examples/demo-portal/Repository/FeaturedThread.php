<?php

namespace Demo\Portal\Repository;

use XF\Entity\Thread;
use XF\Mvc\Entity\Repository;

class FeaturedThread extends Repository
{
	/**
	 * @return \Demo\Portal\Finder\FeaturedThread
	 */
	public function findFeaturedThreadsForPortal()
	{
		/** @var \Demo\Portal\Finder\FeaturedThread $finder */
		$finder = $this->finder('Demo\Portal:FeaturedThread');

		return $finder->forPortal();
	}

	public function featureThread(Thread $thread, $featuredUserId = null)
	{
		$featured = $this->em->find('Demo\Portal:FeaturedThread', $thread->thread_id);
		if ($featured)
		{
			return $featured;
		}

		/** @var \Demo\Portal\Entity\FeaturedThread $featured */
		$featured = $this->em->create('Demo\Portal:FeaturedThread');
		$featured->thread_id = $thread->thread_id;
		$featured->featured_user_id = $featuredUserId ?? \XF::visitor()->user_id;
		$featured->save();

		return $featured;
	}

	public function unfeatureThread(Thread $thread)
	{
		$featured = $this->em->find('Demo\Portal:FeaturedThread', $thread->thread_id);
		if ($featured)
		{
			$featured->delete();
		}
	}
}

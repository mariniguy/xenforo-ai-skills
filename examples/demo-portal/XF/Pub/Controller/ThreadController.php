<?php

namespace Demo\Portal\XF\Pub\Controller;

use XF\Mvc\ParameterBag;

/**
 * Extends XF\Pub\Controller\ThreadController (registered in class_extensions.xml).
 * Adds threads/demo-portal-feature: a confirmation overlay on GET, the toggle on POST.
 */
class ThreadController extends XFCP_ThreadController
{
	public function actionDemoPortalFeature(ParameterBag $params)
	{
		$thread = $this->assertViewableThread($params->thread_id);

		if (!\XF::visitor()->hasPermission('demoPortal', 'feature'))
		{
			return $this->noPermission();
		}

		/** @var \Demo\Portal\Repository\FeaturedThread $repo */
		$repo = $this->repository('Demo\Portal:FeaturedThread');
		$isFeatured = (bool) $thread->DemoPortalFeatured;

		if ($this->isPost())
		{
			if ($isFeatured)
			{
				$repo->unfeatureThread($thread);
			}
			else
			{
				$repo->featureThread($thread);
			}

			return $this->redirect($this->getDynamicRedirect($this->buildLink('threads', $thread)));
		}

		$viewParams = [
			'thread' => $thread,
			'isFeatured' => $isFeatured,
		];
		return $this->view('Demo\Portal:Thread\Feature', 'demo_portal_thread_feature', $viewParams);
	}
}

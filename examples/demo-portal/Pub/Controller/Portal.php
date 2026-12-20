<?php

namespace Demo\Portal\Pub\Controller;

use XF\Mvc\ParameterBag;
use XF\Pub\Controller\AbstractController;

class Portal extends AbstractController
{
	// Same signature as core: no parameter types, no return type.
	protected function preDispatchController($action, ParameterBag $params)
	{
		if (!\XF::visitor()->hasPermission('demoPortal', 'view'))
		{
			throw $this->exception($this->noPermission());
		}
	}

	public function actionIndex(ParameterBag $params)
	{
		/** @var \Demo\Portal\Repository\FeaturedThread $repo */
		$repo = $this->repository('Demo\Portal:FeaturedThread');

		$page = $this->filterPage();
		$perPage = $this->options()->demoPortalThreadsPerPage;

		$finder = $repo->findFeaturedThreadsForPortal();
		$total = $finder->total();

		$this->assertValidPage($page, $perPage, $total, 'portal');

		// Hide threads in forums this visitor can't see. The page may then hold
		// fewer than $perPage rows; that is the usual trade-off for a list that
		// spans forums with different permissions.
		$featuredThreads = $finder->limitByPage($page, $perPage)->fetch()->filterViewable();

		$viewParams = [
			'featuredThreads' => $featuredThreads,
			'page' => $page,
			'perPage' => $perPage,
			'total' => $total,
		];
		return $this->view('Demo\Portal:Portal\Index', 'demo_portal_view', $viewParams);
	}
}

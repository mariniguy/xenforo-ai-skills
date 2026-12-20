<?php

namespace Demo\Portal;

use XF\AddOn\AbstractSetup;
use XF\AddOn\StepRunnerInstallTrait;
use XF\AddOn\StepRunnerUninstallTrait;
use XF\AddOn\StepRunnerUpgradeTrait;
use XF\Db\Schema\Alter;
use XF\Db\Schema\Create;

class Setup extends AbstractSetup
{
	use StepRunnerInstallTrait;
	use StepRunnerUpgradeTrait;
	use StepRunnerUninstallTrait;

	// Every step checks before it changes anything, so an install that stopped
	// halfway can simply be run again.

	public function installStep1()
	{
		$sm = $this->schemaManager();

		if (!$sm->tableExists('xf_demo_portal_featured_thread'))
		{
			$sm->createTable('xf_demo_portal_featured_thread', function (Create $table)
			{
				$table->addColumn('thread_id', 'int');
				$table->addColumn('featured_date', 'int');
				$table->addColumn('featured_user_id', 'int')->setDefault(0);
				$table->addPrimaryKey('thread_id');
				$table->addKey('featured_date');
			});
		}
	}

	public function installStep2()
	{
		$sm = $this->schemaManager();

		if (!$sm->columnExists('xf_forum', 'demo_portal_auto_feature'))
		{
			$sm->alterTable('xf_forum', function (Alter $table)
			{
				$table->addColumn('demo_portal_auto_feature', 'tinyint')->setDefault(0);
			});
		}
	}

	public function installStep3()
	{
		// Everyone who can view nodes may view the portal; moderators who can
		// manage any thread may feature. REPLACE INTO makes this safe to repeat.
		$this->applyGlobalPermission('demoPortal', 'view', 'general', 'viewNode');
		$this->applyGlobalPermission('demoPortal', 'feature', 'forum', 'manageAnyThread');
	}

	public function uninstallStep1()
	{
		$this->schemaManager()->dropTable('xf_demo_portal_featured_thread');
	}

	public function uninstallStep2()
	{
		$sm = $this->schemaManager();

		if ($sm->columnExists('xf_forum', 'demo_portal_auto_feature'))
		{
			$sm->alterTable('xf_forum', function (Alter $table)
			{
				$table->dropColumns(['demo_portal_auto_feature']);
			});
		}
	}

	public function uninstallStep3()
	{
		$this->db()->delete('xf_permission_entry', "permission_group_id = 'demoPortal'");
	}
}

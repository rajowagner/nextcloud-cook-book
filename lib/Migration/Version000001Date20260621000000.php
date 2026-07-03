<?php

declare(strict_types=1);

namespace OCA\MdCookbook\Migration;

use Closure;
use OCA\MdCookbook\Db\RecipeIndexMapper;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000001Date20260621000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable(RecipeIndexMapper::TABLE)) {
			return null;
		}

		$table = $schema->createTable(RecipeIndexMapper::TABLE);

		$table->addColumn('id', Types::BIGINT, [
			'autoincrement' => true,
			'notnull' => true,
		]);
		$table->addColumn('uuid', Types::STRING, ['notnull' => true, 'length' => 36]);
		$table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
		$table->addColumn('path', Types::TEXT, ['notnull' => true]);
		$table->addColumn('title', Types::STRING, ['notnull' => true, 'length' => 255]);
		$table->addColumn('description', Types::TEXT, ['notnull' => false]);
		$table->addColumn('categories', Types::TEXT, ['notnull' => false]);
		$table->addColumn('tags', Types::TEXT, ['notnull' => false]);
		$table->addColumn('prep_time', Types::INTEGER, ['notnull' => false]);
		$table->addColumn('cook_time', Types::INTEGER, ['notnull' => false]);
		$table->addColumn('image', Types::STRING, ['notnull' => false, 'length' => 255]);
		$table->addColumn('related', Types::TEXT, ['notnull' => false]);
		$table->addColumn('search_text', Types::TEXT, ['notnull' => false]);
		$table->addColumn('mtime', Types::BIGINT, ['notnull' => true, 'default' => 0]);

		$table->setPrimaryKey(['id']);
		$table->addUniqueIndex(['user_id', 'uuid'], 'mdcookbook_user_uuid');
		$table->addIndex(['user_id'], 'mdcookbook_user');

		return $schema;
	}
}

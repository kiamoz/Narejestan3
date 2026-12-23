<?php
use yii\db\Migration;

class m261223_000005_add_user_display_name extends Migration
{
    public function safeUp()
    {
        $columns = $this->db->schema->getTableSchema('{{%users}}', true)->columns;
        if (!isset($columns['display_name'])) $this->addColumn('{{%users}}', 'display_name', $this->string(120)->null());
        foreach ((new \yii\db\Query())->from('{{%users}}')->where(['role' => 'resident'])->andWhere(['not', ['unit_id' => null]])->all() as $user) {
            if (trim((string)($user['display_name'] ?? '')) !== '') continue;
            $name = (new \yii\db\Query())->select('resident_name')->from('{{%unit}}')->where(['id' => $user['unit_id']])->scalar();
            if ($name) $this->update('{{%users}}', ['display_name' => preg_replace('/^(آقای|خانم)\s+/u', '', $name)], ['id' => $user['id']]);
        }
    }

    public function safeDown()
    {
        $columns = $this->db->schema->getTableSchema('{{%users}}', true)->columns;
        if (isset($columns['display_name'])) $this->dropColumn('{{%users}}', 'display_name');
    }
}

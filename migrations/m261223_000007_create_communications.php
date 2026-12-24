<?php
use yii\db\Migration;

class m261223_000007_create_communications extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%communications}}', [
            'id'=>$this->primaryKey(), 'type'=>$this->string(20)->notNull(), 'author_id'=>$this->integer()->notNull(),
            'title'=>$this->string(180)->notNull(), 'body'=>$this->text()->notNull(), 'created_at'=>$this->dateTime()->notNull(),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $this->createIndex('idx_communications_type_created','{{%communications}}',['type','created_at']);
        $this->addForeignKey('fk_communications_author','{{%communications}}','author_id','{{%users}}','id','CASCADE','CASCADE');
        $this->createTable('{{%communication_votes}}', [
            'id'=>$this->primaryKey(), 'communication_id'=>$this->integer()->notNull(), 'user_id'=>$this->integer()->notNull(),
            'vote'=>$this->string(10)->notNull(), 'created_at'=>$this->dateTime()->notNull(),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $this->createIndex('ux_communication_vote_user','{{%communication_votes}}',['communication_id','user_id'],true);
        $this->addForeignKey('fk_communication_vote_post','{{%communication_votes}}','communication_id','{{%communications}}','id','CASCADE','CASCADE');
        $this->addForeignKey('fk_communication_vote_user','{{%communication_votes}}','user_id','{{%users}}','id','CASCADE','CASCADE');
    }
    public function safeDown()
    {
        $this->dropTable('{{%communication_votes}}'); $this->dropTable('{{%communications}}');
    }
}

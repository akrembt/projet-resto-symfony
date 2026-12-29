<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Écrite avec l'API Schema pour fonctionner aussi bien sur SQLite que sur MySQL. */
final class Version20261228090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création des tables du restaurant';
    }

    public function up(Schema $schema): void
    {
        $t = $schema->createTable('utilisateur');
        $t->addColumn('id', 'integer', ['autoincrement' => true]);
        $t->addColumn('email', 'string', ['length' => 180]);
        $t->addColumn('roles', 'json');
        $t->addColumn('password', 'string', ['length' => 255]);
        $t->addColumn('prenom', 'string', ['length' => 80]);
        $t->addColumn('nom', 'string', ['length' => 80]);
        $t->addColumn('telephone', 'string', ['length' => 20]);
        $t->addColumn('adresse', 'string', ['length' => 255, 'notnull' => false]);
        $t->addColumn('actif', 'boolean');
        $t->addColumn('cree_le', 'datetime_immutable');
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['email'], 'uniq_utilisateur_email');

        $t = $schema->createTable('categorie');
        $t->addColumn('id', 'integer', ['autoincrement' => true]);
        $t->addColumn('nom', 'string', ['length' => 80]);
        $t->addColumn('description', 'string', ['length' => 255, 'notnull' => false]);
        $t->addColumn('position', 'integer');
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['nom'], 'uniq_categorie_nom');

        $t = $schema->createTable('plat');
        $t->addColumn('id', 'integer', ['autoincrement' => true]);
        $t->addColumn('categorie_id', 'integer');
        $t->addColumn('nom', 'string', ['length' => 120]);
        $t->addColumn('description', 'text');
        $t->addColumn('prix', 'integer');
        $t->addColumn('image', 'string', ['length' => 100, 'notnull' => false]);
        foreach (['vegetarien', 'epice', 'disponible', 'mis_en_avant'] as $c) {
            $t->addColumn($c, 'boolean');
        }
        $t->setPrimaryKey(['id']);
        $t->addIndex(['prix'], 'idx_plat_prix');
        $t->addIndex(['categorie_id'], 'IDX_2038A207BCF5E72D');
        $t->addForeignKeyConstraint('categorie', ['categorie_id'], ['id'], [], 'FK_2038A207BCF5E72D');

        $t = $schema->createTable('table_resto');
        $t->addColumn('id', 'integer', ['autoincrement' => true]);
        $t->addColumn('numero', 'integer');
        $t->addColumn('places', 'integer');
        $t->addColumn('emplacement', 'string', ['length' => 20]);
        $t->addColumn('en_service', 'boolean');
        $t->setPrimaryKey(['id']);
        $t->addUniqueIndex(['numero'], 'uniq_table_numero');

        $t = $schema->createTable('reservation');
        $t->addColumn('id', 'integer', ['autoincrement' => true]);
        $t->addColumn('client_id', 'integer');
        $t->addColumn('table_resto_id', 'integer');
        $t->addColumn('debut', 'datetime_immutable');
        $t->addColumn('personnes', 'integer');
        $t->addColumn('statut', 'string', ['length' => 20]);
        $t->addColumn('note', 'string', ['length' => 500, 'notnull' => false]);
        $t->addColumn('cree_le', 'datetime_immutable');
        $t->setPrimaryKey(['id']);
        $t->addIndex(['debut'], 'idx_reservation_debut');
        $t->addIndex(['client_id'], 'IDX_42C8495519EB6921');
        $t->addIndex(['table_resto_id'], 'IDX_42C84955B9C5C601');
        $t->addForeignKeyConstraint('utilisateur', ['client_id'], ['id'], [], 'FK_42C8495519EB6921');
        $t->addForeignKeyConstraint('table_resto', ['table_resto_id'], ['id'], [], 'FK_42C84955B9C5C601');

        $t = $schema->createTable('commande');
        $t->addColumn('id', 'integer', ['autoincrement' => true]);
        $t->addColumn('client_id', 'integer');
        $t->addColumn('reference', 'string', ['length' => 12]);
        $t->addColumn('mode', 'string', ['length' => 20]);
        $t->addColumn('statut', 'string', ['length' => 20]);
        $t->addColumn('adresse_livraison', 'string', ['length' => 255, 'notnull' => false]);
        $t->addColumn('telephone', 'string', ['length' => 20]);
        $t->addColumn('note', 'string', ['length' => 500, 'notnull' => false]);
        $t->addColumn('frais_livraison', 'integer');
        $t->addColumn('total', 'integer');
        $t->addColumn('cree_le', 'datetime_immutable');
        $t->setPrimaryKey(['id']);
        $t->addIndex(['cree_le'], 'idx_commande_cree_le');
        $t->addUniqueIndex(['reference'], 'uniq_commande_reference');
        $t->addIndex(['client_id'], 'IDX_6EEAA67D19EB6921');
        $t->addForeignKeyConstraint('utilisateur', ['client_id'], ['id'], [], 'FK_6EEAA67D19EB6921');

        $t = $schema->createTable('ligne_commande');
        $t->addColumn('id', 'integer', ['autoincrement' => true]);
        $t->addColumn('commande_id', 'integer');
        $t->addColumn('plat_id', 'integer', ['notnull' => false]);
        $t->addColumn('nom_plat', 'string', ['length' => 120]);
        $t->addColumn('prix_unitaire', 'integer');
        $t->addColumn('quantite', 'integer');
        $t->setPrimaryKey(['id']);
        $t->addIndex(['commande_id'], 'IDX_3170B74B82EA2E54');
        $t->addIndex(['plat_id'], 'IDX_3170B74BD73DB560');
        $t->addForeignKeyConstraint('commande', ['commande_id'], ['id'], ['onDelete' => 'CASCADE'], 'FK_3170B74B82EA2E54');
        $t->addForeignKeyConstraint('plat', ['plat_id'], ['id'], ['onDelete' => 'SET NULL'], 'FK_3170B74BD73DB560');
    }

    public function down(Schema $schema): void
    {
        foreach (['ligne_commande', 'commande', 'reservation', 'table_resto', 'plat', 'categorie', 'utilisateur'] as $table) {
            $schema->dropTable($table);
        }
    }

    public function isTransactional(): bool
    {
        return false;
    }
}

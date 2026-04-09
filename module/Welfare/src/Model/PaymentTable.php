<?php
namespace Welfare\Model;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;

class PaymentTable extends AbstractTableGateway
{
    protected $table = 'wl_payment'; // table name

    public function __construct(Adapter $adapter)
    {
        $this->adapter = $adapter;
    }

    /**
     * Get all records
     */
    public function getAll()
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
        ->order('id DESC');

        return $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->toArray();
    }

    /**
     * Get record(s) by id or condition
     */
    public function get($param)
    {
        $where = is_array($param) ? $param : ['id' => $param];

        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->where($where);

        return $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->toArray();
    }

    /**
     * Get single column value
     */
    public function getColumn($param, $column)
    {
        $where = is_array($param) ? $param : ['id' => $param];

        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->columns([$column])
                      ->where($where);

        $result = $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->toArray();

        return $result[0][$column] ?? null;
    }

    /**
     * Save record (Insert + Update)
     */
    public function save($data)
    {
        if (!is_array($data)) {
            $data = $data->toArray();
        }

        $id = isset($data['id']) ? (int)$data['id'] : 0;

        if ($id > 0) {
            return ($this->update($data, ['id' => $id])) ? $id : 0;
        }

        $this->insert($data);
        return $this->getLastInsertValue();
    }

    /**
     * Delete record
     */
    public function remove($id)
    {
        return $this->delete(['id' => $id]);
    }

    /**
     * Check if value exists
     */
    public function isPresent($column, $value)
    {
        $resultSet = $this->select(function (Select $select) use ($column, $value) {
            $select->where([$column => $value]);
        });

        return count($resultSet->toArray()) > 0;
    }

    /**
     * Get minimum value
     */
    public function getMin($column, $where = null)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->columns(['min' => new Expression('MIN(' . $column . ')')]);

        if ($where) {
            $select->where($where);
        }

        $result = $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->toArray();

        return $result[0]['min'] ?? null;
    }

    /**
     * Get maximum value
     */
    public function getMax($column, $where = null)
    {
        $sql = new Sql($this->adapter);
        $select = $sql->select($this->table)
                      ->columns(['max' => new Expression('MAX(' . $column . ')')]);

        if ($where) {
            $select->where($where);
        }

        $result = $this->adapter
            ->query($sql->getSqlStringForSqlObject($select), Adapter::QUERY_MODE_EXECUTE)
            ->toArray();

        return $result[0]['max'] ?? null;
    }
}

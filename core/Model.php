<?php

namespace Core;

/**
 * Base Model Class
 * All models should extend this class for database operations
 */
abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    protected static array $fillable = [];
    protected static array $hidden = [];
    protected static bool $timestamps = true;
    
    protected array $attributes = [];
    protected bool $exists = false;
    
    /**
     * Get database instance
     */
    protected static function db(): Database
    {
        return Application::$app->db;
    }
    
    /**
     * Get table name
     */
    public static function getTable(): string
    {
        if (static::$table) {
            return static::$table;
        }
        
        // Convert class name to snake_case table name
        $className = (new \ReflectionClass(static::class))->getShortName();
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $className)) . 's';
    }
    
    /**
     * Find record by ID
     */
    public static function find(int|string $id): ?static
    {
        $sql = sprintf(
            "SELECT * FROM %s WHERE %s = :id LIMIT 1",
            static::getTable(),
            static::$primaryKey
        );
        
        $row = static::db()->fetch($sql, ['id' => $id]);
        
        if ($row) {
            return static::hydrate($row);
        }
        
        return null;
    }
    
    /**
     * Find record by ID or throw exception
     */
    public static function findOrFail(int|string $id): static
    {
        $model = static::find($id);
        
        if (!$model) {
            throw new \Exception('Record not found');
        }
        
        return $model;
    }
    
    /**
     * Get all records
     */
    public static function all(): array
    {
        $sql = sprintf("SELECT * FROM %s", static::getTable());
        $rows = static::db()->fetchAll($sql);
        
        return array_map(fn($row) => static::hydrate($row), $rows);
    }
    
    /**
     * Where query
     */
    public static function where(string $column, mixed $operator, mixed $value = null): QueryBuilder
    {
        return (new QueryBuilder(static::class))->where($column, $operator, $value);
    }
    
    /**
     * Create a new record
     */
    public static function create(array $data): static
    {
        $data = static::filterFillable($data);
        
        if (static::$timestamps) {
            $now = date('Y-m-d H:i:s');
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
        }
        
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            static::getTable(),
            $columns,
            $placeholders
        );
        
        static::db()->execute($sql, $data);
        $data[static::$primaryKey] = static::db()->lastInsertId();
        
        return static::hydrate($data);
    }
    
    /**
     * Update the record
     */
    public function update(array $data): bool
    {
        $data = static::filterFillable($data);
        
        if (static::$timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "{$column} = :{$column}";
        }
        
        $data[static::$primaryKey] = $this->attributes[static::$primaryKey];
        
        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s = :%s",
            static::getTable(),
            implode(', ', $sets),
            static::$primaryKey,
            static::$primaryKey
        );
        
        $result = static::db()->execute($sql, $data) > 0;
        
        if ($result) {
            $this->attributes = array_merge($this->attributes, $data);
        }
        
        return $result;
    }
    
    /**
     * Delete the record
     */
    public function delete(): bool
    {
        $sql = sprintf(
            "DELETE FROM %s WHERE %s = :id",
            static::getTable(),
            static::$primaryKey
        );
        
        return static::db()->execute($sql, ['id' => $this->attributes[static::$primaryKey]]) > 0;
    }
    
    /**
     * Filter data to only fillable fields
     */
    protected static function filterFillable(array $data): array
    {
        if (empty(static::$fillable)) {
            return $data;
        }
        
        return array_intersect_key($data, array_flip(static::$fillable));
    }
    
    /**
     * Hydrate model from database row
     */
    protected static function hydrate(array $row): static
    {
        $model = new static();
        $model->attributes = $row;
        $model->exists = true;
        return $model;
    }
    
    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return array_diff_key($this->attributes, array_flip(static::$hidden));
    }
    
    /**
     * Magic getter for attributes
     */
    public function __get(string $name): mixed
    {
        return $this->attributes[$name] ?? null;
    }
    
    /**
     * Magic setter for attributes
     */
    public function __set(string $name, mixed $value): void
    {
        $this->attributes[$name] = $value;
    }
    
    /**
     * Check if attribute exists
     */
    public function __isset(string $name): bool
    {
        return isset($this->attributes[$name]);
    }
}

/**
 * Simple Query Builder
 */
class QueryBuilder
{
    protected string $modelClass;
    protected array $wheres = [];
    protected ?string $orderBy = null;
    protected ?int $limit = null;
    protected ?int $offset = null;
    
    public function __construct(string $modelClass)
    {
        $this->modelClass = $modelClass;
    }
    
    public function where(string $column, mixed $operator, mixed $value = null): self
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        $this->wheres[] = [
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
        ];
        
        return $this;
    }
    
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy = "{$column} {$direction}";
        return $this;
    }
    
    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }
    
    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }
    
    public function get(): array
    {
        $table = $this->modelClass::getTable();
        $sql = "SELECT * FROM {$table}";
        $params = [];
        
        if (!empty($this->wheres)) {
            $whereClauses = [];
            foreach ($this->wheres as $i => $where) {
                $paramName = "where_{$i}";
                $whereClauses[] = "{$where['column']} {$where['operator']} :{$paramName}";
                $params[$paramName] = $where['value'];
            }
            $sql .= " WHERE " . implode(' AND ', $whereClauses);
        }
        
        if ($this->orderBy) {
            $sql .= " ORDER BY {$this->orderBy}";
        }
        
        if ($this->limit) {
            $sql .= " LIMIT {$this->limit}";
        }
        
        if ($this->offset) {
            $sql .= " OFFSET {$this->offset}";
        }
        
        $rows = Application::$app->db->fetchAll($sql, $params);
        
        return array_map(fn($row) => $this->modelClass::hydrate($row), $rows);
    }
    
    public function first(): ?object
    {
        $this->limit = 1;
        $results = $this->get();
        return $results[0] ?? null;
    }
    
    public function count(): int
    {
        $table = $this->modelClass::getTable();
        $sql = "SELECT COUNT(*) as count FROM {$table}";
        $params = [];
        
        if (!empty($this->wheres)) {
            $whereClauses = [];
            foreach ($this->wheres as $i => $where) {
                $paramName = "where_{$i}";
                $whereClauses[] = "{$where['column']} {$where['operator']} :{$paramName}";
                $params[$paramName] = $where['value'];
            }
            $sql .= " WHERE " . implode(' AND ', $whereClauses);
        }
        
        $result = Application::$app->db->fetch($sql, $params);
        return (int) $result['count'];
    }
}

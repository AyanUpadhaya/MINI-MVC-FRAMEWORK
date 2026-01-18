<?php

namespace App\Models;

use Core\Model;

/**
 * User Model
 * Example model demonstrating Model usage
 */
class User extends Model
{
    /**
     * The table associated with the model
     */
    protected static string $table = 'users';
    
    /**
     * The attributes that are mass assignable
     */
    protected static array $fillable = [
        'name',
        'email',
        'password',
    ];
    
    /**
     * The attributes that should be hidden for arrays
     */
    protected static array $hidden = [
        'password',
    ];
    
    /**
     * Check if password matches
     */
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }
    
    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?static
    {
        return static::where('email', $email)->first();
    }
    
    /**
     * Create user with hashed password
     */
    public static function register(array $data): static
    {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        return static::create($data);
    }
}

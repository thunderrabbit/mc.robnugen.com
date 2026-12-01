<?php

class Config
{
    /** @var string */
    public $domain_name = '';  // used for cookies
    /** @var string */
    public $cookie_name = '';  // used for cookies
    /** @var int */
    public $cookie_lifetime = 60 * 60 * 24 * 30; // 30 days
    /** @var string */
    public $app_path = '/home/user/sub.domain.com';

    /**
     * Print PHP errors and uncaught exceptions on screen instead of only
     * logging them. Only for a site strangers cannot reach.
     *
     * @var bool
     */
    public $display_errors = false;

    /** @var string */
    public $dbHost = "eich";
    /** @var string */
    public $dbUser = "";
    /** @var string */
    public $dbPass = "";
    /** @var string */
    public $dbName = "";
}

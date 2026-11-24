const fs = require("fs");

/**
 * Lists the .php files of a directory that belong in a deployed webroot.
 *
 * Single source of truth for deploy-production.js and staging.js. They have to
 * agree on this: the whole point of the staging stack is that the file set
 * running there is the file set that ships.
 *
 * Reading the directory replaces the fixed lists deploy-production.js used to
 * carry: one of them had already left bootcamp-challenges.php undeployed
 * (20/10/2026). The trade is that a scan can also pick up what must NEVER
 * leave the machine — public/admin holds auth.local.php (login bypass) and
 * seed.local.php, both gitignored — so anything carrying the ".local." marker
 * is dropped.
 *
 * @param {string} dir directory to scan
 * @returns {string[]} file names, sorted
 */
function deployablePhp(dir) {
    return fs.readdirSync(dir)
        .filter(f => f.endsWith(".php") && !f.includes(".local."))
        .sort();
}

module.exports = { deployablePhp };

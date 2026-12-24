<?php
/**
 * Work on the ianseo menu once every module has added its entries.
 *
 * The core includes the menu.php files in alphabetical order, then drops each menu that has nothing
 * but its title: it calls count() on every one of them. An object of this class, left among the
 * menus, is therefore called at that very moment, and dropped in turn since it counts for one.
 *
 * Should the core stop counting, the object would only print as a separator: no filter, no error.
 */
final class BeginnerMenuEnd implements Countable
{
    /** Its key among the menus. */
    const KEY = 'BEGINNER_END';

    private $menu;
    private $work;

    /**
     * @param array $menu The menu being built, by reference.
     * @param callable $work Takes the complete menu, returns the one to show. It keeps the menus it
     *                       empties, title included: the core still has to count them.
     */
    public function __construct(array &$menu, callable $work)
    {
        $this->menu = &$menu;
        $this->work = $work;
    }

    #[\ReturnTypeWillChange]
    public function count()
    {
        if ($this->work === null) return 1;
        $work = $this->work;
        $this->work = null;
        $menu = $this->menu;
        unset($menu[self::KEY]);
        $menu = $work($menu);
        // The menus placed before this object have been counted already.
        foreach (array_keys($this->menu) as $key) {
            if ($key === self::KEY) break;
            if (isset($menu[$key]) && is_array($menu[$key]) && count($menu[$key]) === 1) unset($menu[$key]);
        }
        $menu[self::KEY] = $this;
        $this->menu = $menu;
        return 1;
    }

    public function __toString()
    {
        return defined('MENU_DIVIDER') ? MENU_DIVIDER : '';
    }
}

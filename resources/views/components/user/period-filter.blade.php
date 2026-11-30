@props(['label' => 'Payment date', 'target' => 'payments'])

<form class="ts-user-period-filter" data-period-filter data-filter-target="{{ $target }}">
    <label for="{{ $target }}-period">{{ $label }}</label>
    <select id="{{ $target }}-period" name="period">
        <option value="today">Today</option>
        <option value="week">This week</option>
        <option value="month">This month</option>
        <option value="all">All records</option>
    </select>
    <button class="ts-user-button" type="submit">Show</button>
</form>

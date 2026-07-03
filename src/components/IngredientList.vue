<template>
	<ul class="ingredient-list">
		<li v-for="(ing, index) in ingredients"
			:key="index"
			class="ingredient-list__item"
			:class="{ 'ingredient-list__item--checked': checkable && checked[index] }">
			<NcCheckboxRadioSwitch v-if="checkable"
				:model-value="!!checked[index]"
				@update:model-value="toggle(index)">
				<span class="ingredient-list__text">{{ format(ing) }}</span>
			</NcCheckboxRadioSwitch>
			<span v-else class="ingredient-list__text">{{ format(ing) }}</span>
		</li>
	</ul>
</template>

<script>
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import { formatQty, scaleQty } from '../utils/format.js'

export default {
	name: 'IngredientList',
	components: { NcCheckboxRadioSwitch },

	props: {
		ingredients: { type: Array, required: true },
		baseServings: { type: Number, default: null },
		servings: { type: Number, default: null },
		checkable: { type: Boolean, default: false },
	},

	data() {
		return { checked: {} }
	},

	methods: {
		toggle(index) {
			this.checked = { ...this.checked, [index]: !this.checked[index] }
		},

		format(ing) {
			const scaled = scaleQty(ing.qty, this.baseServings, this.servings)
			const qty = formatQty(scaled)
			return [qty, ing.unit, ing.item].filter(Boolean).join(' ')
		},
	},
}
</script>

<style scoped lang="scss">
.ingredient-list {
	list-style: none;
	padding: 0;
	margin: 0;

	&__item {
		padding: 4px 0;

		&--checked .ingredient-list__text {
			text-decoration: line-through;
			opacity: 0.5;
		}
	}

	&__text {
		font-size: 1rem;
	}
}
</style>

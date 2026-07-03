<template>
	<div class="serving-scaler">
		<NcButton type="tertiary"
			:aria-label="t('mdcookbook', 'Fewer servings')"
			:disabled="modelValue <= 1"
			@click="step(-1)">
			<template #icon>
				<Minus :size="20" />
			</template>
		</NcButton>

		<span class="serving-scaler__value">
			{{ n('mdcookbook', '%n serving', '%n servings', modelValue) }}
		</span>

		<NcButton type="tertiary"
			:aria-label="t('mdcookbook', 'More servings')"
			@click="step(1)">
			<template #icon>
				<Plus :size="20" />
			</template>
		</NcButton>
	</div>
</template>

<script>
import NcButton from '@nextcloud/vue/components/NcButton'
import Plus from 'vue-material-design-icons/Plus.vue'
import Minus from 'vue-material-design-icons/Minus.vue'

export default {
	name: 'ServingScaler',
	components: { NcButton, Plus, Minus },

	props: {
		modelValue: { type: Number, required: true },
	},

	emits: ['update:modelValue'],

	methods: {
		step(delta) {
			const next = Math.max(1, this.modelValue + delta)
			this.$emit('update:modelValue', next)
		},
	},
}
</script>

<style scoped lang="scss">
.serving-scaler {
	display: flex;
	align-items: center;
	gap: 8px;

	&__value {
		min-width: 100px;
		text-align: center;
		font-weight: bold;
	}
}
</style>

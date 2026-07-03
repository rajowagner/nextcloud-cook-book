<template>
	<div class="related-picker">
		<div class="related-picker__add">
			<NcSelect class="related-picker__select"
				:options="options"
				:placeholder="t('mdcookbook', 'Find a recipe to link')"
				label="title"
				:model-value="selected"
				@update:model-value="selected = $event" />
			<NcTextField class="related-picker__relation"
				:model-value="relation"
				:label="t('mdcookbook', 'Relation (e.g. variant)')"
				@update:model-value="relation = $event" />
			<NcButton :disabled="!selected" @click="add">
				<template #icon>
					<Plus :size="20" />
				</template>
			</NcButton>
		</div>

		<ul class="related-picker__list">
			<li v-for="(link, i) in modelValue" :key="link.uuid" class="related-picker__item">
				<span class="related-picker__relation-label">{{ link.relation }}</span>
				<span class="related-picker__label">{{ link.label }}</span>
				<NcButton type="tertiary"
					:aria-label="t('mdcookbook', 'Remove link')"
					@click="removeAt(i)">
					<template #icon>
						<Close :size="18" />
					</template>
				</NcButton>
			</li>
		</ul>
	</div>
</template>

<script>
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcButton from '@nextcloud/vue/components/NcButton'
import Plus from 'vue-material-design-icons/Plus.vue'
import Close from 'vue-material-design-icons/Close.vue'

export default {
	name: 'RelatedPicker',
	components: { NcSelect, NcTextField, NcButton, Plus, Close },

	props: {
		// Array of { uuid, relation, label }
		modelValue: { type: Array, default: () => [] },
		// Candidate recipes: [{ uuid, title }]
		candidates: { type: Array, default: () => [] },
		currentUuid: { type: String, default: '' },
	},

	emits: ['update:modelValue'],

	data() {
		return { selected: null, relation: 'related' }
	},

	computed: {
		options() {
			const taken = new Set(this.modelValue.map((l) => l.uuid))
			return this.candidates.filter(
				(c) => c.uuid !== this.currentUuid && !taken.has(c.uuid),
			)
		},
	},

	methods: {
		add() {
			if (!this.selected) {
				return
			}
			const link = {
				uuid: this.selected.uuid,
				relation: this.relation || 'related',
				label: this.selected.title,
			}
			this.$emit('update:modelValue', [...this.modelValue, link])
			this.selected = null
			this.relation = 'related'
		},

		removeAt(index) {
			const next = [...this.modelValue]
			next.splice(index, 1)
			this.$emit('update:modelValue', next)
		},
	},
}
</script>

<style scoped lang="scss">
.related-picker {
	&__add {
		display: flex;
		gap: 8px;
		align-items: flex-end;
	}

	&__select {
		flex: 2;
		min-width: 0;
	}

	&__relation {
		flex: 1;
	}

	&__list {
		list-style: none;
		padding: 0;
		margin: 8px 0 0;
	}

	&__item {
		display: flex;
		align-items: center;
		gap: 8px;
		padding: 4px 0;
	}

	&__relation-label {
		font-size: 0.75rem;
		text-transform: uppercase;
		color: var(--color-text-maxcontrast);
	}

	&__label {
		flex: 1;
	}
}
</style>

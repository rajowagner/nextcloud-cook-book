<template>
	<div v-if="hasAny" class="related">
		<section v-if="links.length" class="related__section">
			<h3>{{ t('mdcookbook', 'Related recipes') }}</h3>
			<ul class="related__list">
				<li v-for="link in links" :key="'l-' + link.uuid">
					<router-link v-if="link.available"
						class="related__chip"
						:to="{ name: 'detail', params: { uuid: link.uuid } }">
						<span class="related__relation">{{ link.relation }}</span>
						{{ link.label }}
					</router-link>
					<span v-else class="related__chip related__chip--dangling"
						:title="t('mdcookbook', 'This recipe is no longer available')">
						<span class="related__relation">{{ link.relation }}</span>
						{{ link.label || t('mdcookbook', 'Unavailable recipe') }}
					</span>
				</li>
			</ul>
		</section>

		<section v-if="backlinks.length" class="related__section">
			<h3>{{ t('mdcookbook', 'Linked from') }}</h3>
			<ul class="related__list">
				<li v-for="bl in backlinks" :key="'b-' + bl.uuid">
					<router-link class="related__chip"
						:to="{ name: 'detail', params: { uuid: bl.uuid } }">
						{{ bl.title }}
					</router-link>
				</li>
			</ul>
		</section>
	</div>
</template>

<script>
export default {
	name: 'RelatedRecipes',

	props: {
		links: { type: Array, default: () => [] },
		backlinks: { type: Array, default: () => [] },
	},

	computed: {
		hasAny() {
			return this.links.length > 0 || this.backlinks.length > 0
		},
	},
}
</script>

<style scoped lang="scss">
.related {
	&__section {
		margin-top: 16px;
	}

	&__list {
		list-style: none;
		padding: 0;
		margin: 8px 0 0;
		display: flex;
		flex-wrap: wrap;
		gap: 8px;
	}

	&__chip {
		display: inline-flex;
		align-items: center;
		gap: 6px;
		padding: 6px 12px;
		border-radius: var(--border-radius-pill);
		background: var(--color-background-hover);
		color: var(--color-main-text);
		text-decoration: none;

		&:hover {
			background: var(--color-primary-element-light);
		}

		&--dangling {
			opacity: 0.5;
			text-decoration: line-through;
		}
	}

	&__relation {
		font-size: 0.75rem;
		text-transform: uppercase;
		color: var(--color-text-maxcontrast);
	}
}
</style>

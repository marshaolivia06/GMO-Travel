export const DEFAULT_LOADING_TEXT = 'Loading the options'

export const isLoading = value => value !== undefined && value !== null && value !== false && value !== 'false'

export const loadingTextOf = attrs => attrs['loading-text'] || attrs.loadingText || DEFAULT_LOADING_TEXT

export const withListLoading = attrs => {
  const rest = { ...attrs }

  delete rest.loading
  delete rest['loading-text']
  delete rest.loadingText
  delete rest['hide-no-data']
  delete rest.hideNoData

  const hidden = attrs.hideNoData ?? (attrs['hide-no-data'] === '' ? true : attrs['hide-no-data'])

  return { ...rest, hideNoData: isLoading(attrs.loading) ? true : hidden }
}

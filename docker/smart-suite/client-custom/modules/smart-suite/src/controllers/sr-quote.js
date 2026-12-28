Espo.define('smart-suite:controllers/sr-quote', 'controllers/record', function (Dep) {

    return Dep.extend({

        actionAiTools: function (options) {
            var isReturn = options.isReturn;

            if (this.getRouter().backProcessed) {
                isReturn = true;
            }

            var key = this.name + 'aiTools';

            if (!isReturn) {
                var stored = this.getStoredMainView(key);

                if (stored) {
                    this.clearStoredMainView(key);
                }
            }

            this.main('smart-suite:views/sr-quote/ai-tools', {
                id: options.id || null,
                entityType: options.entityType || null,
                entityId: options.entityId || null,
                action: options.action || null
            }, null, isReturn, key);
        },

        aiTools: function (options) {
            this.actionAiTools(options);
        },
    });
});

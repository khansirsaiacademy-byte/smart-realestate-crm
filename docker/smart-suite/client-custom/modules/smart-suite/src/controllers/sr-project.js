Espo.define('smart-suite:controllers/sr-project', 'controllers/record', function (Dep) {

    return Dep.extend({

        actionGantt: function (options) {
            var isReturn = options.isReturn;

            if (this.getRouter().backProcessed) {
                isReturn = true;
            }

            var key = this.name + 'gantt';

            if (!isReturn) {
                var stored = this.getStoredMainView(key);

                if (stored) {
                    this.clearStoredMainView(key);
                }
            }

            this.main('smart-suite:views/sr-project/gantt', {
                id: options.id || null
            }, null, isReturn, key);
        },

        gantt: function (options) {
            this.actionGantt(options);
        },
    });
});
